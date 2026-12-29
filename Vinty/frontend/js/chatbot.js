/* Vinty Bot — fenêtre de discussion flottante (parle à chatbot.php) */
(function () {
  if (
    !document.querySelector(".navbar") ||
    document.body.classList.contains("messages-page")
  )
    return;
  const css = document.createElement("link");
  css.rel = "stylesheet";
  css.href = "css/chatbot.css?v=20261229-no-pulse";
  document.head.appendChild(css); // style du widget
  const KEY = "vinty_bot",
    CSRF = () =>
      (document.querySelector('meta[name="csrf"]') || {}).content || "";
  let msgs = [];
  try {
    msgs = JSON.parse(sessionStorage.getItem(KEY)) || [];
  } catch (e) {}
  const save = () => {
    try {
      sessionStorage.setItem(KEY, JSON.stringify(msgs.slice(-30)));
    } catch (e) {}
  };

  const fab = document.createElement("button");
  fab.className = "bot-fab";
  fab.type = "button";
  fab.setAttribute("aria-label", "Assistant Vinty");
  fab.innerHTML = '<i class="fa-solid fa-robot"></i>';
  const box = document.createElement("div");
  box.className = "bot-panel";
  box.hidden = true;
  box.innerHTML =
    '<div class="bot-head"><div class="bot-ava"><i class="fa-solid fa-robot"></i></div><div><b>Vinty Bot</b></div><button type="button" class="bot-x" aria-label="Fermer"><i class="fa-solid fa-xmark"></i></button></div>' +
    '<div class="bot-body" id="botBody"></div><div class="bot-chips" id="botChips"></div>' +
    '<form class="bot-form" id="botForm"><button type="button" id="botImageBtn" aria-label="Envoyer une image"><i class="fa-solid fa-image"></i></button><input type="file" id="botImageInput" accept="image/jpeg,image/png,image/webp" hidden><input id="botInput" maxlength="400" autocomplete="off" placeholder="' +
    (window.VINTY_I18N?.botPlaceholder || "Ask VintyBot…") +
    '"><button type="submit" aria-label="Envoyer"><i class="fa-solid fa-paper-plane"></i></button></form><div class="bot-image-preview" id="botImagePreview" hidden></div>';
  document.body.append(fab, box);
  const body = box.querySelector("#botBody"),
    input = box.querySelector("#botInput"),
    chips = box.querySelector("#botChips"),
    imageBtn = box.querySelector("#botImageBtn"),
    imageInput = box.querySelector("#botImageInput"),
    imagePreview = box.querySelector("#botImagePreview");
  let pendingImage = null;
  let readerResult = "";

  function bubble(role, text, image) {
    const d = document.createElement("div");
    d.className = "bot-msg " + role;
    if (image) {
      const img = document.createElement("img");
      img.src = image;
      img.alt = "Image envoyée";
      img.className = "bot-sent-image";
      d.appendChild(img);
      if (text) {
        const caption = document.createElement("div");
        caption.textContent = text;
        d.appendChild(caption);
      }
    } else d.textContent = text;
    body.appendChild(d);
    return d;
  }
  function cards(list) {
    if (!list || !list.length) return;
    const w = document.createElement("div");
    w.className = "bot-cards";
    list.forEach((a) => {
      const c = document.createElement("a");
      c.className = "bot-card";
      c.href = "annonce.php?id=" + a.id;
      const im = document.createElement("span");
      im.className = "bot-img";
      if (a.image)
        im.style.backgroundImage =
          "url('" + String(a.image).replace(/'/g, "%27") + "')";
      const t = document.createElement("span");
      t.className = "bot-txt";
      const b = document.createElement("b");
      b.textContent = a.titre_fr || a.titre || "";
      if (window.VINTY_I18N) {
        const lang = document.documentElement.lang || "fr";
        b.textContent =
          lang === "en"
            ? a.titre_en || a.titre_fr || a.titre || ""
            : lang === "ar"
              ? a.titre_ar || a.titre_fr || a.titre || ""
              : a.titre_fr || a.titre || "";
      }
      const s = document.createElement("small");
      s.textContent =
        Number(a.prix).toLocaleString("fr-FR") +
        " DH · " +
        a.ville +
        (a.livraison ? " · 🚚" : "");
      t.append(b, s);
      c.append(im, t);
      w.appendChild(c);
    });
    body.appendChild(w);
  }
  function render() {
    body.innerHTML = "";
    if (!msgs.length)
      bubble(
        "bot",
        window.VINTY_I18N?.botGreeting ||
          "Salut 👋 Dis-moi ce que tu cherches (objet, ville, budget) ou pose-moi une question sur Vinty.",
      );
    msgs.forEach((m) => {
      bubble(m.role, m.text, m.image);
      cards(m.annonces);
    });
    chips.hidden = msgs.length > 0;
    body.scrollTop = body.scrollHeight;
  }
  [
    window.VINTY_I18N?.quickPhone || "Je cherche un téléphone",
    window.VINTY_I18N?.quickJacket || "Une veste pas chère à Tanger",
    window.VINTY_I18N?.quickDelivery || "Comment fonctionne la livraison ?",
    window.VINTY_I18N?.quickPublish || "Comment publier une annonce ?",
  ].forEach((q) => {
    const c = document.createElement("button");
    c.type = "button";
    c.textContent = q;
    c.addEventListener("click", () => send(q));
    chips.appendChild(c);
  });

  imageBtn.addEventListener("click", () => imageInput.click());
  imageInput.addEventListener("change", () => {
    const file = imageInput.files && imageInput.files[0];
    if (!file) return;
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
      bubble("bot", "Veuillez envoyer une image JPG, PNG ou WEBP.");
      imageInput.value = "";
      return;
    }
    if (file.size > 8 * 1024 * 1024) {
      bubble("bot", "Cette image dépasse 8 Mo.");
      imageInput.value = "";
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      readerResult = String(reader.result);
      pendingImage = {
        base64: String(reader.result).split(",")[1],
        mime: file.type,
        name: file.name,
      };
      imagePreview.innerHTML =
        '<img alt="Image sélectionnée"><span>' +
        String(file.name).replace(/[<>]/g, "") +
        '</span><button type="button" aria-label="Retirer"><i class="fa-solid fa-xmark"></i></button>';
      imagePreview.querySelector("img").src = String(reader.result);
      imagePreview.hidden = false;
      imagePreview.querySelector("button").addEventListener("click", () => {
        pendingImage = null;
        imagePreview.hidden = true;
        imageInput.value = "";
      });
    };
    reader.readAsDataURL(file);
  });

  let busy = false;
  async function send(text) {
    text = (text || "").trim();
    if ((!text && !pendingImage) || busy) return;
    busy = true;
    input.value = "";
    chips.hidden = true;
    const sentImage = pendingImage ? String(readerResult) : "";
    msgs.push({
      role: "user",
      text: text || "",
      image: sentImage,
    });
    save();
    render();
    const typing = bubble(
      "bot typing",
      window.VINTY_I18N?.botAnalyzing || "Analyse de l’image…",
    );
    body.scrollTop = body.scrollHeight;
    try {
      const r = await fetch("chatbot.php", {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF": CSRF() },
        body: JSON.stringify({
          messages: msgs.slice(-6).map((m) => ({ role: m.role, text: m.text })),
          image: pendingImage?.base64 || "",
          image_mime: pendingImage?.mime || "image/jpeg",
        }),
      });
      if (r.status === 401) {
        location.href = "login.php";
        return;
      }
      const d = await r.json();
      if (!r.ok || !d.reply) throw new Error("bot");
      msgs.push({ role: "bot", text: d.reply, annonces: d.annonces || [] });
    } catch (e) {
      msgs.push({
        role: "bot",
        text: "Désolé, l'assistant est indisponible pour le moment. Réessaie dans un instant.",
      });
    }
    save();
    typing.remove();
    pendingImage = null;
    imagePreview.hidden = true;
    imageInput.value = "";
    render();
    busy = false;
    input.focus();
  }
  box.querySelector("#botForm").addEventListener("submit", (e) => {
    e.preventDefault();
    send(input.value);
  });
  const toggle = (open) => {
    box.hidden = !open;
    fab.classList.toggle("open", open);
    if (open) {
      render();
      setTimeout(() => input.focus(), 50);
    }
  };
  fab.addEventListener("click", () => toggle(box.hidden));
  box.querySelector(".bot-x").addEventListener("click", () => toggle(false));
})();
