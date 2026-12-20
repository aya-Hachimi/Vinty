document.addEventListener("DOMContentLoaded", () => {
    const chatMessages   = document.getElementById('chatMessages');
    const messageForm    = document.getElementById('messageForm');
    const messageInput   = document.getElementById('messageInput');
    const btnPhoto       = document.getElementById('btnPhoto');
    const fileInput      = document.getElementById('fileInput');
    const btnAudio       = document.getElementById('btnAudio');
    const btnLocation    = document.getElementById('btnLocation');

    const openProfileModal = document.getElementById('openProfileModal');
    const profileModal     = document.getElementById('profileModal');
    const closeModal       = document.getElementById('closeModal');
    const btnBlock         = document.getElementById('btnBlock');
    const btnReport        = document.getElementById('btnReport');
    const btnOpenFullProfile = document.getElementById('btnOpenFullProfile');
    const btnViewAccount   = document.getElementById('btnViewAccount');

    const blockModal  = document.getElementById('blockModal');
    const blockForm   = document.getElementById('blockForm');
    const cancelBlock = document.getElementById('cancelBlock');

    const btnCall      = document.getElementById('btnCall');
    const callModal    = document.getElementById('callModal');
    const btnEndCall   = document.getElementById('btnEndCall');
    const btnMute      = document.getElementById('btnMute');
    const btnSpeaker   = document.getElementById('btnSpeaker');
    const callStatus   = document.getElementById('callStatus');
    const callTimerEl  = document.getElementById('callTimer');

    const contextMenu = document.getElementById('contextMenu');
    const ctxCopy     = document.getElementById('ctxCopy');
    const ctxEdit     = document.getElementById('ctxEdit');
    const ctxDelete   = document.getElementById('ctxDelete');
    let currentMessage = null;

    /* ---------- Utilitaires ---------- */
    const escapeHtml = (s) => {
        const d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    };
    const now = () => new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    const scrollBottom = () => { if (chatMessages) chatMessages.scrollTop = chatMessages.scrollHeight; };

    /* ---------- Envoi texte ---------- */
    function sendMessage(text) {
        if (!chatMessages || !text.trim()) return;
        const div = document.createElement('div');
        div.className = 'message sent';
        div.dataset.id = Date.now();
        div.innerHTML = `<p class="msg-text">${escapeHtml(text)}</p><span class="time">${now()}</span>`;
        chatMessages.appendChild(div);
        scrollBottom();
        messageInput.value = '';
        messageInput.focus();
    }

    if (messageForm) {
        messageForm.addEventListener('submit', (e) => {
            e.preventDefault();
            sendMessage(messageInput.value);
        });
    }
    if (messageInput) {
        messageInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage(messageInput.value);
            }
        });
    }

    /* ---------- Photo ---------- */
    if (btnPhoto && fileInput) {
        btnPhoto.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                const div = document.createElement('div');
                div.className = 'message sent';
                div.innerHTML = `<img class="msg-img" src="${ev.target.result}"><span class="time">${now()}</span>`;
                chatMessages.appendChild(div);
                scrollBottom();
            };
            reader.readAsDataURL(file);
            fileInput.value = '';
        });
    }

    /* ---------- Audio (simulation) ---------- */
    if (btnAudio) {
        btnAudio.addEventListener('click', () => {
            btnAudio.style.color = '#ef4444';
            btnAudio.innerHTML = '<i class="fa-solid fa-circle"></i>';
            setTimeout(() => {
                btnAudio.style.color = '';
                btnAudio.innerHTML = '<i class="fa-solid fa-microphone"></i>';
                const div = document.createElement('div');
                div.className = 'message sent';
                div.innerHTML = `<p class="msg-text"><i class="fa-solid fa-play"></i> Message vocal (0:05)</p><span class="time">${now()}</span>`;
                chatMessages.appendChild(div);
                scrollBottom();
            }, 2000);
        });
    }

    /* ---------- Localisation (GPS réel) ---------- */
    if (btnLocation) {
        btnLocation.addEventListener('click', () => {
            if (!navigator.geolocation) {
                alert("La géolocalisation n'est pas supportée.");
                return;
            }
            btnLocation.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const { latitude, longitude } = pos.coords;
                    const mapsUrl = `https://www.google.com/maps?q=${latitude},${longitude}`;
                    const div = document.createElement('div');
                    div.className = 'message sent';
                    div.innerHTML = `
                        <a class="msg-location" href="${mapsUrl}" target="_blank" rel="noopener">
                            <i class="fa-solid fa-location-dot"></i>
                            <div class="loc-info">
                                <strong>Ma position</strong>
                                <small>${latitude.toFixed(4)}, ${longitude.toFixed(4)} — Ouvrir la carte</small>
                            </div>
                        </a>
                        <span class="time">${now()}</span>`;
                    chatMessages.appendChild(div);
                    scrollBottom();
                    btnLocation.innerHTML = '<i class="fa-solid fa-location-dot"></i>';
                },
                (err) => {
                    btnLocation.innerHTML = '<i class="fa-solid fa-location-dot"></i>';
                    let msg = "Impossible d'obtenir votre position.";
                    if (err.code === 1) msg = "Accès à la localisation refusé.";
                    alert(msg);
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });
    }

    /* ---------- Modale profil ---------- */
    if (openProfileModal && profileModal) {
        openProfileModal.addEventListener('click', () => profileModal.classList.add('active'));
    }
    if (closeModal && profileModal) {
        closeModal.addEventListener('click', () => profileModal.classList.remove('active'));
    }

    /* ---------- Voir le compte complet ---------- */
    function goToFullProfile() {
        const uid  = btnViewAccount?.dataset.uid;
        const name = btnViewAccount?.dataset.name || 'cet utilisateur';
        if (uid) {
            window.location.href = `profil.php?id=${uid}`;
        } else {
            alert(`Profil de ${name} (compte de démonstration).`);
        }
    }
    if (btnViewAccount) btnViewAccount.addEventListener('click', goToFullProfile);
    if (btnOpenFullProfile) btnOpenFullProfile.addEventListener('click', goToFullProfile);

    /* ---------- Blocage avec rapport obligatoire ---------- */
    if (btnBlock) {
        btnBlock.addEventListener('click', () => {
            profileModal?.classList.remove('active');
            blockModal?.classList.add('active');
        });
    }
    if (cancelBlock) {
        cancelBlock.addEventListener('click', () => {
            blockModal?.classList.remove('active');
            blockForm?.reset();
        });
    }
    if (blockForm) {
        blockForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const reason  = document.getElementById('blockReason').value;
            const details = document.getElementById('blockDetails').value.trim();
            if (!reason)               { alert("Sélectionnez un motif."); return; }
            if (details.length < 10)   { alert("Le rapport doit faire au moins 10 caractères."); return; }

            // À brancher sur un endpoint backend :
            // fetch('api/block.php', { method:'POST', body: JSON.stringify({ reason, details }) });
            console.log('Blocage :', { reason, details });

            blockModal.classList.remove('active');
            blockForm.reset();
            alert("✅ Le compte a été bloqué. Votre rapport a été enregistré.");
        });
    }

    /* ---------- Signalement ---------- */
    if (btnReport) {
        btnReport.addEventListener('click', () => {
            const raison = prompt("Pourquoi signalez-vous ce compte ?\n(Spam, Arnaque, Harcèlement...)");
            if (raison && raison.trim()) {
                alert("Merci. Votre signalement a été transmis à la modération.");
                profileModal?.classList.remove('active');
            }
        });
    }

    /* ---------- Appel vocal ---------- */
    let callInterval = null;
    let callSeconds  = 0;
    let mediaStream  = null;
    let isMuted      = false;

    if (btnCall) {
        btnCall.addEventListener('click', async () => {
            callModal?.classList.add('active');
            callSeconds = 0;
            callTimerEl.textContent = '00:00';
            callStatus.textContent  = 'Connexion…';
            isMuted = false;
            btnMute?.classList.remove('active');
            btnMute.innerHTML = '<i class="fa-solid fa-microphone-slash"></i>';

            try {
                mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
                callStatus.textContent = 'Appel en cours…';
            } catch {
                callStatus.textContent = 'Micro non disponible (appel simulé)';
            }

            setTimeout(() => {
                if (!callModal?.classList.contains('active')) return;
                callStatus.textContent = 'En communication';
                callInterval = setInterval(() => {
                    callSeconds++;
                    const m = String(Math.floor(callSeconds / 60)).padStart(2, '0');
                    const s = String(callSeconds % 60).padStart(2, '0');
                    callTimerEl.textContent = `${m}:${s}`;
                }, 1000);
            }, 1200);
        });
    }

    function endCall() {
        clearInterval(callInterval);
        callInterval = null;
        if (mediaStream) {
            mediaStream.getTracks().forEach(t => t.stop());
            mediaStream = null;
        }
        callModal?.classList.remove('active');
        if (callStatus)  callStatus.textContent = 'Préparation de l\'appel...';
        if (callTimerEl) callTimerEl.textContent = '00:00';
    }

    if (btnEndCall) btnEndCall.addEventListener('click', endCall);

    if (btnMute) {
        btnMute.addEventListener('click', () => {
            if (!mediaStream) return;
            isMuted = !isMuted;
            mediaStream.getAudioTracks().forEach(t => t.enabled = !isMuted);
            btnMute.classList.toggle('active', isMuted);
            btnMute.innerHTML = isMuted
                ? '<i class="fa-solid fa-microphone"></i>'
                : '<i class="fa-solid fa-microphone-slash"></i>';
        });
    }

    if (btnSpeaker) {
        btnSpeaker.addEventListener('click', () => btnSpeaker.classList.toggle('active'));
    }

    /* ---------- Menu contextuel ---------- */
    if (chatMessages && contextMenu) {
        chatMessages.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            const msg = e.target.closest('.message');
            if (msg) showContextMenu(e.pageX, e.pageY, msg);
        });
        chatMessages.addEventListener('dblclick', (e) => {
            const msg = e.target.closest('.message');
            if (msg) showContextMenu(e.pageX, e.pageY, msg);
        });
    }

    function showContextMenu(x, y, msgElement) {
        currentMessage = msgElement;
        contextMenu.style.left = x + 'px';
        contextMenu.style.top  = y + 'px';
        contextMenu.classList.add('active');
        const isSent = msgElement.classList.contains('sent');
        ctxEdit.style.display   = isSent ? 'flex' : 'none';
        ctxDelete.style.display = isSent ? 'flex' : 'none';
    }

    document.addEventListener('click', (e) => {
        if (contextMenu && !contextMenu.contains(e.target)) {
            contextMenu.classList.remove('active');
        }
    });

    if (ctxCopy) {
        ctxCopy.addEventListener('click', () => {
            const txtEl = currentMessage?.querySelector('.msg-text');
            if (txtEl) navigator.clipboard.writeText(txtEl.innerText);
            alert("Message copié !");
            contextMenu.classList.remove('active');
        });
    }

    if (ctxEdit) {
        ctxEdit.addEventListener('click', () => {
            const txtEl = currentMessage?.querySelector('.msg-text');
            if (!txtEl) return;
            const nouveau = prompt("Modifier le message :", txtEl.innerText);
            if (nouveau !== null && nouveau.trim() !== '') {
                txtEl.innerText = nouveau;
            }
            contextMenu.classList.remove('active');
        });
    }

    if (ctxDelete) {
        ctxDelete.addEventListener('click', () => {
            if (confirm("Supprimer ce message ?")) currentMessage?.remove();
            contextMenu.classList.remove('active');
        });
    }
});