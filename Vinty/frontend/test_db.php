<?php
/* Page de test : ouvre http://localhost/Vinty/test_db.php  — à SUPPRIMER avant de publier le site */
require_once __DIR__ . '/db.php';
echo '<meta charset="utf-8"><body style="font-family:sans-serif;padding:30px">';
echo '<h2 style="color:#16a34a">✅ Connexion à la base « ' . htmlspecialchars($DB_NAME) . ' » réussie</h2>';
foreach (['users', 'categories', 'annonces', 'favoris'] as $t) {
    try {
        $n = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        echo "<p>✅ Table <b>$t</b> : $n ligne(s)</p>";
    } catch (PDOException $e) {
        echo "<p style='color:#dc2626'>❌ Table <b>$t</b> introuvable — relance database/schema.sql</p>";
    }
}
