<?php

$DB_HOST = 'localhost';
$DB_NAME = 'Vinty';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {
    die("Erreur de connexion à la base de données.");
}

if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'password'")->fetchColumn()) {
    $pdo->exec('ALTER TABLE users ADD COLUMN password VARCHAR(255) NULL AFTER phone');
}

if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'username'")->fetchColumn()) {
    $pdo->exec('ALTER TABLE users ADD COLUMN username VARCHAR(50) NULL AFTER id');
}
if (!$pdo->query("SHOW INDEX FROM users WHERE Key_name = 'users_username_unique'")->fetch()) {
    $pdo->exec('ALTER TABLE users ADD UNIQUE INDEX users_username_unique (username)');
}

foreach ([
    'titre_en' => 'VARCHAR(150) NULL',
    'titre_ar' => 'VARCHAR(150) NULL',
    'description_en' => 'TEXT NULL',
    'description_ar' => 'TEXT NULL',
] as $column => $definition) {
    $exists = $pdo->query("SHOW COLUMNS FROM annonces LIKE " . $pdo->quote($column))->fetchColumn();
    if (!$exists) $pdo->exec("ALTER TABLE annonces ADD COLUMN `$column` $definition");
}

$pdo->exec("CREATE TABLE IF NOT EXISTS avis_annonces (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    annonce_id INT NOT NULL,
    user_id INT NOT NULL,
    note TINYINT UNSIGNED NOT NULL,
    commentaire TEXT NOT NULL,
    photo VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY avis_annonce_user_unique (annonce_id, user_id),
    CONSTRAINT avis_annonces_annonce_fk FOREIGN KEY (annonce_id) REFERENCES annonces(id) ON DELETE CASCADE,
    CONSTRAINT avis_annonces_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$reviewPhotoColumn = $pdo->query("SHOW COLUMNS FROM avis_annonces LIKE 'photo'")->fetchColumn();
if (!$reviewPhotoColumn) $pdo->exec('ALTER TABLE avis_annonces ADD COLUMN photo VARCHAR(255) NULL AFTER commentaire');
