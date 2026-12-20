<?php
/* Ancienne page de recherche : tout passe maintenant par categorie.php */
$qs = $_SERVER['QUERY_STRING'] ?? '';
header('Location: categorie.php' . ($qs ? '?' . $qs : ''));
exit;
