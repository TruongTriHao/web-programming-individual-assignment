<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

$siteUrl = rtrim(APP_CANONICAL_BASE_URL, '/') . APP_BASE_URL;
$urls = [
    $siteUrl . '/',
    $siteUrl . '/about',
    $siteUrl . '/memberships',
];

$classResult = $conn->execute_query(
    'SELECT id FROM fitness_classes WHERE status = "active" ORDER BY id'
);
if ($classResult) {
    while ($class = $classResult->fetch_assoc()) {
        $urls[] = $siteUrl . '/pages/item_details.php?id='
            . rawurlencode((string) $class['id']);
    }
    $classResult->free();
}

$trainerResult = $conn->execute_query(
    'SELECT t.id
     FROM trainers t
     JOIN users u ON u.id = t.user_id
     WHERE t.status = "active" AND u.role = "trainer"
     ORDER BY t.id'
);
if ($trainerResult) {
    while ($trainer = $trainerResult->fetch_assoc()) {
        $urls[] = $siteUrl . '/pages/trainer_profile.php?id='
            . rawurlencode((string) $trainer['id']);
    }
    $trainerResult->free();
}
$conn->close();

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach ($urls as $url) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($url, ENT_XML1, 'UTF-8') . "</loc>\n";
    echo "  </url>\n";
}
echo '</urlset>', "\n";
