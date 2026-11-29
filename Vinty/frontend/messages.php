<?php
session_start();

// --- SIMULATION DES DONNÉES ---
$contacts = [
    ['id' => 1, 'nom' => 'Ahmed (Vendeur)', 'photo' => 'https://i.pravatar.cc/150?img=11', 'dernier_msg' => 'Bonjour, est-ce toujours dispo ?', 'time' => '10:30'],
    ['id' => 2, 'nom' => 'Sara', 'photo' => 'https://i.pravatar.cc/150?img=5', 'dernier_msg' => 'Je vous envoie les photos.', 'time' => 'Hier'],
];

$contact_actif_id = isset($_GET['contact']) ? (int)$_GET['contact'] : 1;
$contact_actif = $contacts[0]; 
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messagerie - Vinty</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/messages.css"> 
</head>
<body>

    <!-- CONTENEUR PLEIN ÉCRAN -->
    <div class="messenger-app">
        
        <!-- --- COLONNE GAUCHE : LISTE DES DISCUSSIONS --- -->
        <aside class="chat-sidebar">
            <div class="sidebar-top">
                <!-- FLÈCHE DE RETOUR -->
                <a href="index.html" class="btn-back" title="Retour à l'accueil">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <h2>Messages</h2>
            </div>
            
            <div class="chat-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" placeholder="Rechercher une discussion...">
            </div>
            
            <div class="chat-list">
                <?php foreach ($contacts as $c): ?>
                    <a href="messages.php?contact=<?= $c['id'] ?>" class="chat-item <?= $c['id'] == $contact_actif_id ? 'active' : '' ?>">
                        <img src="<?= $c['photo'] ?>" alt="Avatar">
                        <div class="chat-info">
                            <div class="chat-name-time">
                                <h4><?= $c['nom'] ?></h4>
                                <span><?= $c['time'] ?></span>
                            </div>
                            <p><?= $c['dernier_msg'] ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>

        <!-- --- COLONNE DROITE : ZONE DE CHAT --- -->
        <main class="chat-main">
            
            <!-- En-tête du chat (Clic sur le profil pour bloquer/signaler) -->
            <div class="chat-header">
                <!-- Zone cliquable pour ouvrir la modale de profil -->
                <div class="chat-user" id="openProfileModal">
                    <img src="<?= $contact_actif['photo'] ?>" alt="Avatar">
                    <div>
                        <h3><?= $contact_actif['nom'] ?></h3>
                        <!-- Statut "En ligne" supprimé -->
                        <span class="subtext">Cliquez pour voir le profil</span>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <div class="chat-messages" id="chatMessages">
                <div class="message received" data-id="1">
                    <p class="msg-text">Bonjour, je suis intéressé par votre annonce. Est-elle toujours disponible ?</p>
                    <span class="time">10:28</span>
                </div>
                <div class="message sent" data-id="2">
                    <p class="msg-text">Bonjour ! Oui, elle est toujours disponible.</p>
                    <span class="time">10:30</span>
                </div>
            </div>

            <!-- Zone de saisie -->
            <div class="chat-input-area">
                <button class="btn-attach" id="btnPhoto"><i class="fa-solid fa-image"></i></button>
                <input type="file" id="fileInput" accept="image/*" hidden>
                
                <input type="text" id="messageInput" placeholder="Écrivez votre message...">
                
                <button class="btn-attach" id="btnAudio" title="Message vocal"><i class="fa-solid fa-microphone"></i></button>
                <button class="btn-send" id="btnSend"><i class="fa-solid fa-paper-plane"></i></button>
            </div>

        </main>
    </div>

    <!-- MODALE PROFIL (Cachée par défaut) -->
    <div class="modal-overlay" id="profileModal">
        <div class="modal-content">
            <div class="modal-header">
                <img src="<?= $contact_actif['photo'] ?>" alt="Avatar" class="modal-avatar">
                <h2><?= $contact_actif['nom'] ?></h2>
                <p>Membre depuis 2024</p>
            </div>
            <div class="modal-actions">
                <button class="btn-modal danger" id="btnBlock"><i class="fa-solid fa-ban"></i> Bloquer ce compte</button>
                <button class="btn-modal danger" id="btnReport"><i class="fa-solid fa-flag"></i> Signaler ce compte</button>
            </div>
            <button class="btn-close-modal" id="closeModal">Fermer</button>
        </div>
    </div>

    <!-- MENU CONTEXTUEL POUR LES MESSAGES (Copier/Modifier/Supprimer) -->
    <div class="context-menu" id="contextMenu">
        <button id="ctxCopy"><i class="fa-regular fa-copy"></i> Copier</button>
        <button id="ctxEdit"><i class="fa-solid fa-pen"></i> Modifier</button>
        <button id="ctxDelete" class="danger"><i class="fa-solid fa-trash"></i> Supprimer</button>
    </div>

    <script src="js/messages.js"></script>
</body>
</html>