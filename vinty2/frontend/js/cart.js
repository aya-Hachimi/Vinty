/* ============================================================
   VINTY — messagerie : conversations, messages, photos, vocaux,
   blocage, signalement et appels vocaux (WebRTC)
   ============================================================ */
(function () {
    'use strict';
    const $ = s => document.querySelector(s);
    const toast = m => window.vintyToast && vintyToast(m);
    const ME = window.CHAT.me;
    const ICE = { iceServers: [{ urls: 'stun:stun.l.google.com:19302' }, { urls: 'stun:stun1.l.google.com:19302' }] };

    async function api(file, action, data, method) {
        method = method || (data ? 'POST' : 'GET');
        let url = file + '?action=' + action, opt = { method, headers: { 'X-CSRF': vintyCsrf() }, cache: 'no-store' };
        if (method === 'GET') { if (data) url += '&' + new URLSearchParams(data); }
        else { const fd = data instanceof FormData ? data : new FormData(); if (!(data instanceof FormData)) Object.entries(data || {}).forEach(([k, v]) => fd.append(k, v)); opt.body = fd; }
        try { const r = await fetch(url, opt); if (r.status === 401) { location.href = 'login.php'; return {}; } return await r.json(); } catch (e) { return { error: 'network' }; }
    }
    const chat = (a, d, m) => api('chat_api.php', a, d, m);
    const callApi = (a, d, m) => api('call_api.php', a, d, m);

    /* ---------- Éléments ---------- */
    const el = { list: $('#convList'), pane: $('#chatPane'), empty: $('#emptyState'), msgs: $('#msgs'), input: $('#msgInput'), blocked: $('#blockedBar'), composer: $('#composer'),
                 headName: $('#headName'), headAvatar: $('#headAvatar'), messenger: $('#messenger') };
    let convs = [], active = null, other = null, blockState = { by_me: false, by_other: false }, lastId = 0, lastDay = '', pollT = null, ctxMsg = null;

    function avatarInto(node, u) {
        node.innerHTML = ''; node.textContent = '';
        if (u && u.avatar) { const i = document.createElement('img'); i.src = u.avatar; i.alt = ''; node.appendChild(i); } else node.textContent = (u && u.initial) || 'V';
    }

    /* ---------- Liste des conversations ---------- */
    async function loadList() {
        const d = await chat('list'); if (!d.conversations) return; convs = d.conversations; renderList();
    }
    function renderList() {
        const q = ($('#convSearch').value || '').toLowerCase(); el.list.innerHTML = '';
        const shown = convs.filter(c => c.other.name.toLowerCase().includes(q));
        if (!shown.length) { el.list.innerHTML = '<p class="m-none">' + (convs.length ? 'Aucun résultat' : 'Aucune discussion pour l\'instant.<br>Ouvre une annonce et clique sur « Contacter ».') + '</p>'; return; }
        shown.forEach(c => {
            const a = document.createElement('button'); a.type = 'button'; a.className = 'm-conv' + (c.id === active ? ' active' : '');
            a.innerHTML = '<div class="m-avatar"></div><div class="m-conv-info"><div class="row"><b></b><small></small></div><div class="row"><p></p><span class="m-unread" hidden></span></div></div>';
            avatarInto(a.querySelector('.m-avatar'), c.other);
            a.querySelector('b').textContent = c.other.name;
            a.querySelector('small').textContent = c.last ? c.last.time : '';
            a.querySelector('p').textContent = c.last ? (c.last.mine ? 'Toi : ' : '') + c.last.text : 'Nouvelle discussion';
            const u = a.querySelector('.m-unread'); if (c.unread && c.id !== active) { u.textContent = c.unread; u.hidden = false; a.classList.add('has-unread'); }
            a.addEventListener('click', () => openConv(c.id)); el.list.appendChild(a);
        });
    }
    $('#convSearch').addEventListener('input', renderList);

    /* ---------- Ouvrir une conversation ---------- */
    async function openConv(id) {
        active = id; lastId = 0; lastDay = ''; el.msgs.innerHTML = ''; el.empty.hidden = true; el.pane.hidden = false;
        el.messenger.classList.add('chat-open'); history.replaceState(null, '', 'messages.php?contact=' + id); renderList();
        const c = convs.find(x => x.id === id); if (c) setOther(c.other);
        await poll(true); el.input.focus({ preventScroll: true });
    }
    function setOther(u) {
        other = u; el.headName.textContent = u.name; avatarInto(el.headAvatar, u);
    }
    function applyBlock(b) {
        blockState = b; const any = b.by_me || b.by_other;
        el.composer.hidden = any; el.blocked.hidden = !any; $('#btnCall').disabled = any;
        el.blocked.innerHTML = b.by_me ? '<i class="fa-solid fa-ban"></i> Tu as bloqué cet utilisateur. <button type="button" id="unblockBtn">Débloquer</button>' : '<i class="fa-solid fa-ban"></i> Tu ne peux plus écrire à cet utilisateur.';
        $('#btnBlock span').textContent = b.by_me ? 'Débloquer' : 'Bloquer';
        const ub = $('#unblockBtn'); if (ub) ub.addEventListener('click', toggleBlock);
    }

    /* ---------- Messages ---------- */
    function dayLabel(day) {
        const d = new Date(day + 'T00:00:00'), t = new Date(); t.setHours(0, 0, 0, 0); const diff = Math.round((t - d) / 864e5);
        return diff === 0 ? "Aujourd'hui" : diff === 1 ? 'Hier' : d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
    }
    function renderMsg(m) {
        if (m.day !== lastDay) { lastDay = m.day; const s = document.createElement('div'); s.className = 'm-day'; s.textContent = dayLabel(m.day); el.msgs.appendChild(s); }
        const w = document.createElement('div'); w.dataset.id = m.id;
        if (m.type === 'call') {
            w.className = 'm-call'; const missed = /manqué|refusé/.test(m.body);
            w.innerHTML = '<span class="' + (missed ? 'miss' : '') + '"><i class="fa-solid ' + (missed ? 'fa-phone-slash' : 'fa-phone') + '"></i> <em></em> <small></small></span>';
            w.querySelector('em').textContent = m.body; w.querySelector('small').textContent = m.time;
        } else {
            w.className = 'm-msg ' + (m.mine ? 'mine' : 'theirs'); const b = document.createElement('div'); b.className = 'bubble';
            if (m.type === 'image') { const i = document.createElement('img'); i.src = m.file; i.loading = 'lazy'; i.addEventListener('click', () => window.open(m.file, '_blank')); b.appendChild(i); b.classList.add('media'); }
            else if (m.type === 'audio') { const a = document.createElement('audio'); a.controls = true; a.preload = 'none'; a.src = m.file; b.appendChild(a); b.classList.add('audio'); }
            else { const p = document.createElement('p'); p.className = 'txt'; p.textContent = m.body; b.appendChild(p); }
            const meta = document.createElement('span'); meta.className = 'meta'; meta.innerHTML = '<span class="ed"></span><span class="tm"></span><i class="fa-solid fa-check-double tick"></i>';
            meta.querySelector('.tm').textContent = m.time; if (m.edited) meta.querySelector('.ed').textContent = 'modifié · ';
            if (!m.mine) meta.querySelector('.tick').remove(); else if (m.read) w.classList.add('read');
            b.appendChild(meta);
            if (m.mine) { const mb = document.createElement('button'); mb.type = 'button'; mb.className = 'msg-more'; mb.innerHTML = '<i class="fa-solid fa-chevron-down"></i>'; mb.addEventListener('click', e => openCtx(e, m, w)); b.appendChild(mb);
                          b.addEventListener('contextmenu', e => { e.preventDefault(); openCtx(e, m, w); }); }
            else b.addEventListener('contextmenu', e => { if (m.type === 'text') { e.preventDefault(); openCtx(e, m, w); } });
            w.appendChild(b);
        }
        el.msgs.appendChild(w); lastId = Math.max(lastId, m.id);
    }
    async function poll(first) {
        if (!active) return;
        const id = active, after = lastId, d = await chat('poll', { conv: id, after }, 'GET'); if (id !== active || d.error) return;
        const near = el.msgs.scrollHeight - el.msgs.scrollTop - el.msgs.clientHeight < 140;
        if (d.other) setOther(d.other); if (d.block) applyBlock(d.block);
        const fresh = d.messages || [];
        // messages supprimés / modifiés / lus depuis la dernière fois (on ne regarde que les anciens : id <= after)
        if (d.existing) {
            const ex = new Map(d.existing.map(r => [String(r.id), r])), minId = d.existing.length ? +d.existing[d.existing.length - 1].id : 0;
            el.msgs.querySelectorAll('.m-msg, .m-call').forEach(n => {
                const nid = +n.dataset.id; if (nid > after || nid < minId) return; const r = ex.get(n.dataset.id);
                if (!r) { n.remove(); return; }
                const t = n.querySelector('.txt'); if (t && t.textContent !== r.body) { t.textContent = r.body; n.querySelector('.ed').textContent = 'modifié · '; }
                if (r.read_at) n.classList.add('read');
            });
        }
        fresh.forEach(renderMsg);
        if (fresh.length || first) { if (first || near || fresh.some(m => m.mine)) el.msgs.scrollTop = el.msgs.scrollHeight; if (fresh.some(m => !m.mine)) loadList(); }
    }
    function schedulePoll() { clearInterval(pollT); pollT = setInterval(() => { if (!document.hidden) poll(); }, 2000); }

    /* ---------- Envoi ---------- */
    async function sendText() {
        const body = el.input.value.trim(); if (!body || !active) return;
        el.input.value = ''; const d = await chat('send', { conv: active, body });
        if (d.error === 'blocked') toast('Tu ne peux pas écrire à cet utilisateur.'); else { await poll(); loadList(); }
    }
    $('#btnSend').addEventListener('click', sendText);
    el.input.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendText(); } });
    $('#btnPhoto').addEventListener('click', () => $('#fileInput').click());
    $('#fileInput').addEventListener('change', async function () {
        const f = this.files[0]; this.value = ''; if (!f || !active) return;
        const fd = new FormData(); fd.append('conv', active); fd.append('kind', 'image'); fd.append('file', f);
        const d = await chat('upload', fd); if (d.ok) { await poll(); loadList(); } else toast('Photo refusée (JPG, PNG, WEBP — 8 Mo max).');
    });

    /* ---------- Message vocal (enregistrement) ---------- */
    let rec = null, recChunks = [], recT = null, recStart = 0;
    $('#btnMic').addEventListener('click', async () => {
        if (!navigator.mediaDevices || !window.MediaRecorder) { toast('Enregistrement impossible : utilise http://localhost ou HTTPS.'); return; }
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            recChunks = []; rec = new MediaRecorder(stream); rec.ondataavailable = e => e.data.size && recChunks.push(e.data);
            rec.start(); recStart = Date.now(); $('#recBar').hidden = false; el.composer.hidden = true;
            recT = setInterval(() => { const s = Math.floor((Date.now() - recStart) / 1000); $('#recTime').textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); if (s >= 180) stopRec(true); }, 250);
        } catch (e) { toast('Micro refusé ou introuvable.'); }
    });
    function stopRec(send) {
        if (!rec) return; clearInterval(recT); $('#recBar').hidden = true; el.composer.hidden = false;
        const r = rec; rec = null;
        r.onstop = async () => {
            r.stream.getTracks().forEach(t => t.stop()); if (!send || !recChunks.length) return;
            const blob = new Blob(recChunks, { type: r.mimeType || 'audio/webm' }); const fd = new FormData();
            fd.append('conv', active); fd.append('kind', 'audio'); fd.append('file', blob, 'vocal.webm');
            const d = await chat('upload', fd); if (d.ok) { await poll(); loadList(); } else toast("Le message vocal n'a pas pu être envoyé.");
        };
        r.stop();
    }
    $('#recSend').addEventListener('click', () => stopRec(true)); $('#recCancel').addEventListener('click', () => stopRec(false));

    /* ---------- Menu d'un message : copier / modifier / supprimer ---------- */
    const ctx = $('#ctxMenu');
    function openCtx(e, m, node) {
        e.stopPropagation(); ctxMsg = { m, node };
        $('#ctxEdit').style.display = m.mine && m.type === 'text' ? '' : 'none'; $('#ctxDelete').style.display = m.mine ? '' : 'none'; $('#ctxCopy').style.display = m.type === 'text' ? '' : 'none';
        ctx.classList.add('open'); const x = Math.min(e.clientX, innerWidth - 190), y = Math.min(e.clientY, innerHeight - 150); ctx.style.left = x + 'px'; ctx.style.top = y + 'px';
    }
    document.addEventListener('click', () => { ctx.classList.remove('open'); $('#menuDrop').classList.remove('open'); });
    $('#ctxCopy').addEventListener('click', () => { navigator.clipboard && navigator.clipboard.writeText(ctxMsg.node.querySelector('.txt').textContent); toast('Message copié'); });
    $('#ctxEdit').addEventListener('click', async () => {
        const cur = ctxMsg.node.querySelector('.txt').textContent, neu = prompt('Modifier le message :', cur);
        if (neu !== null && neu.trim() && neu.trim() !== cur) { const d = await chat('edit', { id: ctxMsg.m.id, body: neu.trim() }); if (d.ok) { ctxMsg.node.querySelector('.txt').textContent = neu.trim(); ctxMsg.node.querySelector('.ed').textContent = 'modifié · '; } }
    });
    $('#ctxDelete').addEventListener('click', async () => {
        if (!confirm('Supprimer ce message ?')) return; const d = await chat('delete', { id: ctxMsg.m.id }); if (d.ok) { ctxMsg.node.remove(); loadList(); }
    });

    /* ---------- Bloquer / signaler ---------- */
    $('#btnMenu').addEventListener('click', e => { e.stopPropagation(); $('#menuDrop').classList.toggle('open'); });
    async function toggleBlock() {
        if (!other) return; if (!blockState.by_me && !confirm('Bloquer ' + other.name + ' ? Vous ne pourrez plus vous écrire ni vous appeler.')) return;
        const d = await chat('block', { user_id: other.id }); if (d.ok) { toast(d.blocked ? 'Utilisateur bloqué' : 'Utilisateur débloqué'); poll(); }
    }
    $('#btnBlock').addEventListener('click', toggleBlock);
    $('#btnReport').addEventListener('click', () => { $('#reportName').textContent = other ? other.name : ''; $('#reportModal').hidden = false; });
    $('#reportCancel').addEventListener('click', () => { $('#reportModal').hidden = true; });
    $('#reportModal').addEventListener('click', e => { if (e.target.id === 'reportModal') e.currentTarget.hidden = true; });
    $('#reportSend').addEventListener('click', async () => {
        const d = await chat('report', { user_id: other.id, motif: $('#reportMotif').value, details: $('#reportDetails').value });
        $('#reportModal').hidden = true; $('#reportDetails').value = ''; toast(d.ok ? 'Signalement envoyé. Merci !' : "Le signalement n'a pas pu être envoyé.");
    });
    $('#btnBackList').addEventListener('click', () => { el.messenger.classList.remove('chat-open'); active = null; el.pane.hidden = true; el.empty.hidden = false; history.replaceState(null, '', 'messages.php'); renderList(); });

    /* ============================================================
       APPEL VOCAL (WebRTC) — la voix passe de navigateur à navigateur,
       call_api.php ne fait que transmettre l'offre / la réponse / les candidats
       ============================================================ */
    const ov = $('#callOverlay'), remoteAudio = $('#remoteAudio');
    let call = null;       // { id, role, pc, stream, remoteSet, pendingIce, sentIce, lastIce, timer, poll, t0 }
    let ringCtx = null, ringT = null;

    function ring(on) {                                  // sonnerie simple (WebAudio)
        clearInterval(ringT); if (ringCtx) { try { ringCtx.close(); } catch (e) {} ringCtx = null; } if (!on) return;
        try {
            ringCtx = new (window.AudioContext || window.webkitAudioContext)();
            const beep = () => { if (!ringCtx) return; [0, .35].forEach(t => { const o = ringCtx.createOscillator(), g = ringCtx.createGain(); o.frequency.value = 440 + (on === 'in' ? 120 : 0); o.connect(g); g.connect(ringCtx.destination);
                g.gain.setValueAtTime(0.0001, ringCtx.currentTime + t); g.gain.exponentialRampToValueAtTime(.15, ringCtx.currentTime + t + .03); g.gain.exponentialRampToValueAtTime(.0001, ringCtx.currentTime + t + .25); o.start(ringCtx.currentTime + t); o.stop(ringCtx.currentTime + t + .3); }); };
            beep(); ringT = setInterval(beep, 2200);
        } catch (e) {}
    }
    function overlay(name, avatarUser, status, buttons) {
        ov.hidden = false; $('#callName').textContent = name; avatarInto($('#callAvatar'), avatarUser); $('#callStatus').textContent = status;
        const box = $('#callBtns'); box.innerHTML = '';
        buttons.forEach(b => { const x = document.createElement('button'); x.type = 'button'; x.className = 'call-btn ' + b.cls; x.innerHTML = '<i class="fa-solid ' + b.icon + '"></i><span>' + b.label + '</span>'; x.addEventListener('click', b.fn); box.appendChild(x); });
    }
    function cleanupCall(msg) {
        if (!call) return; clearInterval(call.poll); clearInterval(call.timer); ring(false);
        try { call.pc && call.pc.close(); } catch (e) {} call.stream && call.stream.getTracks().forEach(t => t.stop()); remoteAudio.srcObject = null;
        call = null; ov.hidden = true; if (msg) toast(msg); loadList(); poll();
    }
    function makePc(stream) {
        const pc = new RTCPeerConnection(ICE); stream.getTracks().forEach(t => pc.addTrack(t, stream));
        pc.ontrack = e => { remoteAudio.srcObject = e.streams[0]; remoteAudio.play().catch(() => {}); };
        pc.onicecandidate = e => { if (e.candidate) { call.queueIce.push(JSON.stringify(e.candidate)); flushIce(); } };
        pc.onconnectionstatechange = () => {
            if (!call) return;
            if (pc.connectionState === 'connected' && !call.t0) { call.t0 = Date.now(); ring(false); $('#callStatus').textContent = '00:00';
                call.timer = setInterval(() => { const s = Math.floor((Date.now() - call.t0) / 1000); $('#callStatus').textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0'); }, 500); }
            if (pc.connectionState === 'failed') hangup('Connexion perdue');
        };
        return pc;
    }
    async function flushIce() {                          // envoie les candidats dès que l'id d'appel est connu
        if (!call || !call.id) return; while (call && call.queueIce.length) await callApi('ice', { call: call.id, candidate: call.queueIce.shift() });
    }
    async function getMic() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { toast('Appel impossible : ouvre le site via http://localhost ou HTTPS.'); return null; }
        try { return await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } }); } catch (e) { toast('Autorise le micro pour passer un appel.'); return null; }
    }
    function activeButtons() {
        return [{ cls: 'mute', icon: 'fa-microphone', label: 'Muet', fn: function () { if (!call) return; const t = call.stream.getAudioTracks()[0]; t.enabled = !t.enabled; this.classList.toggle('on', !t.enabled); this.querySelector('i').className = 'fa-solid ' + (t.enabled ? 'fa-microphone' : 'fa-microphone-slash'); } },
                { cls: 'hang', icon: 'fa-phone-slash', label: 'Raccrocher', fn: () => hangup() }];
    }

    /* --- Appeler --- */
    $('#btnCall').addEventListener('click', async () => {
        if (call || !active || !other) return;
        const stream = await getMic(); if (!stream) return;
        call = { role: 'caller', stream, queueIce: [], pendingIce: [], lastIce: 0, remoteSet: false, id: 0 };
        overlay(other.name, other, 'Appel en cours…', [{ cls: 'hang', icon: 'fa-phone-slash', label: 'Annuler', fn: () => hangup() }]); ring('out');
        call.pc = makePc(stream);
        const offer = await call.pc.createOffer(); await call.pc.setLocalDescription(offer);
        const d = await callApi('start', { conv: active, offer: JSON.stringify(call.pc.localDescription) });
        if (!d.ok) { cleanupCall(d.error === 'busy' ? "Cet utilisateur est déjà en appel." : d.error === 'blocked' ? 'Appel impossible (blocage).' : "L'appel n'a pas pu démarrer."); return; }
        call.id = d.id; flushIce(); call.poll = setInterval(pollCall, 1000);
    });

    /* --- Boucle de signalisation (appelant ET appelé) --- */
    async function pollCall() {
        if (!call || !call.id) return;
        const d = await callApi('poll', { call: call.id, after: call.lastIce }, 'GET'); if (!call || d.error) return;
        if (['ended', 'declined', 'missed'].includes(d.status)) { cleanupCall(d.status === 'declined' ? 'Appel refusé' : d.status === 'missed' ? 'Pas de réponse' : 'Appel terminé'); return; }
        if (call.role === 'caller' && d.answer && !call.remoteSet) {
            await call.pc.setRemoteDescription(JSON.parse(d.answer)); call.remoteSet = true; $('#callStatus').textContent = 'Connexion…';
            overlay(other ? other.name : $('#callName').textContent, other, 'Connexion…', activeButtons());
        }
        (d.ice || []).forEach(r => { call.lastIce = Math.max(call.lastIce, +r.id); call.pendingIce.push(JSON.parse(r.candidate)); });
        if (call.remoteSet) while (call.pendingIce.length) { try { await call.pc.addIceCandidate(call.pendingIce.shift()); } catch (e) {} }
    }
    async function hangup(msg) {
        if (!call) return; const id = call.id; cleanupCall(msg || null); if (id) await callApi('hangup', { call: id });
    }

    /* --- Répondre à un appel entrant --- */
    let incoming = null;
    async function checkIncoming() {
        if (call || document.hidden) return;
        const d = await callApi('incoming'); const badge = $('#msgBadge');
        if (!d.call) { if (incoming && ov && !call) { ring(false); ov.hidden = true; } incoming = null; return; }
        if (incoming && incoming.id === d.call.id) return; incoming = d.call;
        const c = convs.find(x => x.id === d.call.conv); const u = c ? c.other : { name: d.call.name, initial: (d.call.name || 'V')[0] };
        overlay(u.name, u, 'Appel vocal entrant…', [{ cls: 'hang', icon: 'fa-phone-slash', label: 'Refuser', fn: async () => { ring(false); ov.hidden = true; const id = incoming.id; incoming = null; await callApi('hangup', { call: id }); loadList(); poll(); } },
                                                      { cls: 'accept', icon: 'fa-phone', label: 'Répondre', fn: () => acceptCall(u) }]); ring('in');
    }
    async function acceptCall(u) {
        const inc = incoming; if (!inc) return; ring(false);
        const stream = await getMic(); if (!stream) { await callApi('hangup', { call: inc.id }); ov.hidden = true; incoming = null; return; }
        call = { role: 'callee', id: inc.id, stream, queueIce: [], pendingIce: [], lastIce: 0, remoteSet: false }; incoming = null;
        overlay(u.name, u, 'Connexion…', activeButtons());
        const d = await callApi('poll', { call: call.id, after: 0 }, 'GET'); if (!d.offer) { cleanupCall("L'appel n'est plus disponible"); return; }
        call.pc = makePc(stream); await call.pc.setRemoteDescription(JSON.parse(d.offer)); call.remoteSet = true;
        const ans = await call.pc.createAnswer(); await call.pc.setLocalDescription(ans);
        const r = await callApi('answer', { call: call.id, answer: JSON.stringify(call.pc.localDescription) }); if (!r.ok) { cleanupCall("L'appel a pris fin"); return; }
        flushIce(); call.poll = setInterval(pollCall, 1000); pollCall();
    }

    addEventListener('beforeunload', () => {          // onglet fermé pendant un appel : on raccroche
        if (call && call.id) { const fd = new FormData(); fd.append('call', call.id); fd.append('csrf', vintyCsrf()); navigator.sendBeacon('call_api.php?action=hangup', fd); }
    });

    /* ---------- Démarrage ---------- */
    (async function init() {
        await loadList(); schedulePoll(); setInterval(() => { if (!document.hidden) loadList(); }, 6000);
        if (window.CHAT.conv && convs.some(c => c.id === window.CHAT.conv)) await openConv(window.CHAT.conv);
        checkIncoming(); setInterval(checkIncoming, 3000);
    })();
})();
