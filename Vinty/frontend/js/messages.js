document.addEventListener("DOMContentLoaded", () => {
    // Éléments du chat
    const chatMessages = document.getElementById('chatMessages');
    const messageInput = document.getElementById('messageInput');
    const btnSend = document.getElementById('btnSend');
    const btnPhoto = document.getElementById('btnPhoto');
    const fileInput = document.getElementById('fileInput');
    const btnAudio = document.getElementById('btnAudio');

    // Modale Profil (Bloquer / Signaler)
    const openProfileModal = document.getElementById('openProfileModal');
    const profileModal = document.getElementById('profileModal');
    const closeModal = document.getElementById('closeModal');
    const btnBlock = document.getElementById('btnBlock');
    const btnReport = document.getElementById('btnReport');

    // Menu contextuel (Copier / Modifier / Supprimer)
    const contextMenu = document.getElementById('contextMenu');
    const ctxCopy = document.getElementById('ctxCopy');
    const ctxEdit = document.getElementById('ctxEdit');
    const ctxDelete = document.getElementById('ctxDelete');
    let currentMessage = null; // Garde en mémoire le message cliqué

    // --- 1. ENVOYER UN MESSAGE ---
    function sendMessage(text) {
        if (text.trim() === '') return;
        const messageDiv = document.createElement('div');
        messageDiv.className = 'message sent';
        messageDiv.dataset.id = Date.now();
        
        const time = new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
        messageDiv.innerHTML = `<p class="msg-text">${text}</p><span class="time">${time}</span>`;

        chatMessages.appendChild(messageDiv);
        chatMessages.scrollTop = chatMessages.scrollHeight;
        messageInput.value = '';
    }

    btnSend.addEventListener('click', () => sendMessage(messageInput.value));
    messageInput.addEventListener('keypress', (e) => { if (e.key === 'Enter') sendMessage(messageInput.value); });

    // --- 2. PHOTO ET AUDIO ---
    btnPhoto.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = (event) => {
                const messageDiv = document.createElement('div');
                messageDiv.className = 'message sent';
                messageDiv.innerHTML = `<img src="${event.target.result}" style="max-width:100%; border-radius:10px; margin-bottom:5px;"><span class="time">À l'instant</span>`;
                chatMessages.appendChild(messageDiv);
                chatMessages.scrollTop = chatMessages.scrollHeight;
            };
            reader.readAsDataURL(file);
        }
    });

    btnAudio.addEventListener('click', () => {
        btnAudio.style.color = '#ef4444'; 
        btnAudio.innerHTML = '<i class="fa-solid fa-circle"></i>'; 
        setTimeout(() => {
            btnAudio.style.color = '#64748b';
            btnAudio.innerHTML = '<i class="fa-solid fa-microphone"></i>';
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message sent';
            messageDiv.innerHTML = `<p class="msg-text"><i class="fa-solid fa-play"></i> Message vocal (0:05)</p><span class="time">À l'instant</span>`;
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }, 2000);
    });

    // --- 3. GESTION DU CLIC SUR LE PROFIL (Modale) ---
    openProfileModal.addEventListener('click', () => {
        profileModal.classList.add('active');
    });
    closeModal.addEventListener('click', () => {
        profileModal.classList.remove('active');
    });
    
    // Bloquer / Signaler
    btnBlock.addEventListener('click', () => {
        if (confirm("Voulez-vous vraiment bloquer ce compte ? Il ne pourra plus vous envoyer de messages.")) {
            alert("Le compte a été bloqué.");
            profileModal.classList.remove('active');
        }
    });

    btnReport.addEventListener('click', () => {
        const raison = prompt("Pourquoi signalez-vous ce compte ?\n(Spam, Arnaque, Harcèlement...)");
        if (raison) {
            alert("Merci. Votre signalement a été transmis à l'équipe de modération.");
            profileModal.classList.remove('active');
        }
    });

    // --- 4. GESTION DU MENU CONTEXTUEL SUR LES MESSAGES ---
    
    // Clic gauche ou droit sur un message pour ouvrir le menu
    chatMessages.addEventListener('contextmenu', (e) => {
        e.preventDefault(); // Empêche le menu par défaut du navigateur
        const msg = e.target.closest('.message');
        if (msg) showContextMenu(e.pageX, e.pageY, msg);
    });

    // (Optionnel) Double clic pour ouvrir le menu (plus facile sur mobile)
    chatMessages.addEventListener('dblclick', (e) => {
        const msg = e.target.closest('.message');
        if (msg) showContextMenu(e.pageX, e.pageY, msg);
    });

    function showContextMenu(x, y, msgElement) {
        currentMessage = msgElement;
        contextMenu.style.left = x + 'px';
        contextMenu.style.top = y + 'px';
        contextMenu.classList.add('active');

        // On ne peut modifier/supprimer que nos propres messages (les messages "sent")
        if (!msgElement.classList.contains('sent')) {
            ctxEdit.style.display = 'none';
            ctxDelete.style.display = 'none';
        } else {
            ctxEdit.style.display = 'flex';
            ctxDelete.style.display = 'flex';
        }
    }

    // Fermer le menu si on clique ailleurs
    document.addEventListener('click', (e) => {
        if (!contextMenu.contains(e.target)) {
            contextMenu.classList.remove('active');
        }
    });

    // Action : COPIER
    ctxCopy.addEventListener('click', () => {
        const texte = currentMessage.querySelector('.msg-text').innerText;
        navigator.clipboard.writeText(texte);
        alert("Message copié !");
        contextMenu.classList.remove('active');
    });

    // Action : MODIFIER
    ctxEdit.addEventListener('click', () => {
        const texteActuel = currentMessage.querySelector('.msg-text').innerText;
        const nouveauTexte = prompt("Modifier le message :", texteActuel);
        if (nouveauTexte !== null && nouveauTexte.trim() !== '') {
            currentMessage.querySelector('.msg-text').innerText = nouveauTexte;
        }
        contextMenu.classList.remove('active');
    });

    // Action : SUPPRIMER
    ctxDelete.addEventListener('click', () => {
        if (confirm("Supprimer ce message ?")) {
            currentMessage.remove();
        }
        contextMenu.classList.remove('active');
    });
});