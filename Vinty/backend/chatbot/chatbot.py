"""Vinty Bot — assistant (Gemini Flash) qui aide à trouver des annonces et à utiliser le site.
Lancer :  uvicorn chatbot:app --port 8001
"""
import os, re, base64
from contextvars import ContextVar

import pymysql
from dotenv import load_dotenv
from fastapi import FastAPI, Header, HTTPException
from pydantic import BaseModel
from google import genai
from google.genai import types

from pathlib import Path

load_dotenv(Path(__file__).resolve().parent / ".env")

MODEL  = os.getenv("GEMINI_MODEL", "gemini-3.5-flash-lite")
SECRET = os.getenv("INTERNAL_TOKEN", "")
client = genai.Client(api_key=os.getenv("GEMINI_API_KEY"))
app    = FastAPI(title="Vinty Bot")

DB = dict(host=os.getenv("DB_HOST", "localhost"), user=os.getenv("DB_USER", "root"),
          password=os.getenv("DB_PASS", ""), database=os.getenv("DB_NAME", "Vinty"),
          charset="utf8mb4", cursorclass=pymysql.cursors.DictCursor)

# ---------------------------------------------------------------------------
# PROMPT SYSTÈME : volontairement très court (≈ 170 tokens) → pas cher
# ---------------------------------------------------------------------------
SYSTEM = """Tu es Vinty Bot, l'assistant du site d'annonces Vinty (Maroc). LANGUE OBLIGATOIRE : identifie la langue du DERNIER message utilisateur et réponds exclusivement dans cette langue. Si le message est en anglais, réponds en anglais. S'il est en français, réponds en français. S'il est en arabe classique ou moderne, réponds en arabe standard. S'il contient des mots ou formulations marocaines/darija comme "chno", "kifach", "bghit", "chhal", "wach", "dakchi", "safi", "mzyan", "ghadi", "lly", "daba", réponds naturellement en darija marocaine avec l'alphabet arabe ou latin selon celui utilisé par l'utilisateur. Ne mélange pas les langues et ne change pas de langue à cause de l'historique. En 3 phrases maximum.
Missions : 1) trouver des annonces avec l'outil search_annonces ; 2) expliquer le site.
Règles : pour toute recherche d'objet, appelle search_annonces avec 1 à 4 mots-clés FRANÇAIS au singulier (traduis si besoin). Ne cite jamais d'annonce ou de prix hors résultats de l'outil. Les cartes s'affichent automatiquement : ne recopie pas la liste, commente en une phrase (meilleur choix, prix, livraison). Sans résultat : propose d'élargir (autre mot, ville, budget). Hors sujet : refuse poliment en une phrase.
Site : livraison optionnelle selon le vendeur, paiement à la réception ; une commande par vendeur, suivi dans Compte > Mes commandes ; changer une photo : Compte > Mes annonces ; signaler : menu ⋮ dans Messages ; appel vocal : icône téléphone dans Messages."""

# annonces trouvées pendant CETTE requête (pour afficher les cartes sans dépenser de tokens)
_found: ContextVar[list] = ContextVar("found", default=[])


def search_annonces(mots: str, ville: str = "", prix_max: int = 0, etat: str = "", livraison: bool = False) -> str:
    """Cherche des annonces Vinty. mots: 1-4 mots-clés français. etat: neuf ou occasion (vide = les deux). prix_max en DH (0 = sans limite)."""
    words = [w for w in re.findall(r"\w+", mots.lower()) if len(w) > 2][:5]
    if not words:
        return "aucun mot-clé"
    score, sparams = [], []
    for w in words:                       # titre x3, catégorie x2, description x1
        score.append("(a.titre LIKE %s)*3 + (c.nom LIKE %s)*2 + COALESCE(p.nom LIKE %s, 0)*2 + (a.description LIKE %s)")
        sparams += [f"%{w}%"] * 4
    where, wparams = ["a.statut = 'Publiée'"], []
    if ville.strip():
        where.append("a.ville LIKE %s");          wparams.append(f"%{ville.strip()}%")
    if prix_max and prix_max > 0:
        where.append("a.prix <= %s");             wparams.append(prix_max)
    if etat.strip().lower() in ("neuf", "occasion"):
        where.append("a.type_annonce = %s");      wparams.append(etat.strip().lower())
    if livraison:
        where.append("a.livraison = 1")
    sql = f"""SELECT a.id, a.titre, a.titre_en, a.titre_ar, a.prix, a.ville, a.etat, a.livraison, a.image, ({' + '.join(score)}) AS s
              FROM annonces a JOIN categories c ON c.id = a.categorie_id LEFT JOIN categories p ON p.id = c.parent_id
              WHERE {' AND '.join(where)} HAVING s > 0 ORDER BY s DESC, a.created_at DESC LIMIT 5"""
    con = pymysql.connect(**DB)
    try:
        with con.cursor() as cur:
            cur.execute(sql, sparams + wparams)
            rows = cur.fetchall()
    finally:
        con.close()
    if not rows:
        return "aucun résultat"
    _found.get().extend({"id": r["id"], "titre": r["titre"], "titre_fr": r["titre"], "titre_en": r["titre_en"] or "", "titre_ar": r["titre_ar"] or "", "prix": float(r["prix"]), "ville": r["ville"],
                         "image": r["image"], "livraison": bool(r["livraison"])} for r in rows)
    # format ultra-compact renvoyé au modèle : id|titre|prix|ville|état|liv
    return "\n".join(f"{r['id']}|{r['titre'][:45]}|{int(r['prix'])}|{r['ville']}|{r['etat']}|{'L' if r['livraison'] else '-'}" for r in rows)


class Msg(BaseModel):
    role: str          # "user" ou "bot"
    text: str

class Req(BaseModel):
    messages: list[Msg]
    image: str = ""
    image_mime: str = "image/jpeg"



def detect_language(text: str) -> str:
    lower = text.lower()
    darija_tokens = ("chno", "kifach", "bghit", "chhal", "wach", "dakchi", "safi", "mzyan", "ghadi", "daba", "kayn", "fin", "ach", "lly")
    if any(token in lower for token in darija_tokens):
        return "darija marocaine"
    if re.search(r"[\u0600-\u06FF]", text):
        return "arabe standard"
    if re.search(r"\b(the|how|what|where|when|please|delivery|phone|search|find|order|price|hello|hi)\b", lower):
        return "anglais"
    if re.search(r"\b(comment|quoi|quel|quelle|où|bonjour|livraison|cherche|prix|commande|annonce|bonjour)\b", lower):
        return "français"
    return "français"


def _config(thinking: bool, language_hint: str = "français") -> types.GenerateContentConfig:
    system = SYSTEM + f"\nLANGUE DÉTERMINÉE POUR CETTE RÉPONSE : {language_hint}. Respecte strictement cette langue."
    kw = dict(system_instruction=system, tools=[search_annonces], max_output_tokens=180, temperature=0.2)
    if thinking:                                    # coupe la « réflexion » payante (économise des tokens)
        kw["thinking_config"] = types.ThinkingConfig(thinking_budget=0)
    return types.GenerateContentConfig(**kw)


@app.post("/chat")
def chat(req: Req, x_token: str = Header(default="")):
    if SECRET and x_token != SECRET:
        raise HTTPException(403, "token invalide")
    _found.set([])
    msgs = [m for m in req.messages[-6:] if m.text.strip()]          # 6 derniers messages seulement
    while msgs and msgs[0].role != "user":
        msgs.pop(0)
    if not msgs and not req.image:
        raise HTTPException(400, "message vide")
    contents = [types.Content(role="user" if m.role == "user" else "model",
                              parts=[types.Part(text=m.text[:400])]) for m in msgs]
    latest_user_text = next((m.text for m in reversed(msgs) if m.role == "user"), "")
    if req.image:
        try:
            image_bytes = base64.b64decode(req.image, validate=True)
            if len(image_bytes) > 8 * 1024 * 1024:
                raise HTTPException(400, "image trop volumineuse")
            mime = req.image_mime if req.image_mime in ("image/jpeg", "image/png", "image/webp") else "image/jpeg"
            contents.append(types.Content(role="user", parts=[
                types.Part(text="Analyse rapidement cette photo: objet, marque, modèle, couleur, état visible. Donne 2 à 4 mots-clés français au singulier, appelle search_annonces une seule fois, puis commente brièvement les correspondances. Ne suppose aucun prix."),
                types.Part.from_bytes(data=image_bytes, mime_type=mime),
            ]))
        except HTTPException:
            raise
        except Exception:
            raise HTTPException(400, "image invalide")
    contents.append(types.Content(role="user", parts=[types.Part(text=f"LANGUE EXACTE DU DERNIER MESSAGE: anglais/français/arabe/darija marocaine. Si c'est de la darija marocaine, réponds en darija marocaine naturelle; si c'est de l'arabe standard, réponds en arabe standard. Message: {latest_user_text[:400]}" )]))
    language_hint = detect_language(latest_user_text)
    lower_latest = latest_user_text.lower()
    general_arabic = re.search(r"[\u0600-\u06FF]", latest_user_text) and any(word in lower_latest for word in ("توصيل", "livraison", "delivery", "commande", "طلب", "دفع"))
    darija_general = language_hint == "darija marocaine" and any(word in lower_latest for word in ("livraison", "delivery", "tawsil", "twssel", "commande", "طلب"))
    if general_arabic:
        return {"reply": "التوصيل في فينتي اختياري ويعتمد على خيارات البائع. يدفع العميل عند الاستلام، ويمكن اختيار التوصيل أو الاستلام عند تأكيد الطلب.", "annonces": []}
    if darija_general:
        return {"reply": "A-livraison f Vinty katkoun optional 7sab l-vendeur. T9der tkhiyar livraison aw retrait fach tconfirmi l-commande, o l-paiement kaykoun 3and l-istlam.", "annonces": []}
    r = client.models.generate_content(model=MODEL, contents=contents, config=_config(False, language_hint))
    reply = (r.text or "").strip()
    has_arabic = bool(re.search(r"[\u0600-\u06FF]", reply))
    has_latin = bool(re.search(r"[A-Za-z]", reply))
    fallback = ""
    if language_hint == "arabe standard":
        fallback = "مرحباً بك في فينتي. يمكنك طلب المساعدة حول الإعلانات والتوصيل والشراء. فضلاً وضّح ما الذي تبحث عنه."
        if not has_arabic or has_latin:
            reply = fallback
    elif language_hint == "darija marocaine":
        fallback = "Salam! Kifach n9der n3awnk? Golia 3lach bghiti (chi produit, ville, ou budget)."
        if not reply or (has_arabic and not any(token in latest_user_text.lower() for token in ("kifach", "bghit", "chno"))):
            reply = fallback
    elif not reply:
        reply = "Je n'ai pas bien compris, peux-tu reformuler ?" if language_hint == "français" else "I didn't understand. Could you rephrase it?"
    return {"reply": reply, "annonces": _found.get()[:5]}




