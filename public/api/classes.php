<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

$queryInput = $_GET['q'] ?? '';
$query = is_string($queryInput) ? trim($queryInput) : '';
$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
$trainerInput = $_GET['trainer'] ?? '';
$trainer = is_string($trainerInput) ? trim($trainerInput) : '';
$mode = $_GET['mode'] ?? '';

if ($mode === 'suggestions') {
    if (strlen($query) < 2) {
        json_response(['success' => true, 'suggestions' => []]);
    }

    $suggestionSql = 'SELECT fc.id, fc.name, cc.name AS category
                      FROM fitness_classes fc
                      JOIN class_categories cc ON cc.id = fc.category_id
                      LEFT JOIN trainers t ON t.id = fc.trainer_id
                      LEFT JOIN users u ON u.id = t.user_id
                      WHERE fc.status = "active" AND fc.name LIKE ?';
    $suggestionParams = ["%$query%"];

    if ($categoryId && $categoryId > 0) {
        $suggestionSql .= ' AND fc.category_id = ?';
        $suggestionParams[] = $categoryId;
    }

    if ($trainer !== '') {
        $suggestionSql .= ' AND u.full_name = ?';
        $suggestionParams[] = $trainer;
    }

    $suggestionSql .= ' ORDER BY fc.name LIMIT 8';

    try {
        $suggestions = $conn->execute_query($suggestionSql, $suggestionParams)->fetch_all(MYSQLI_ASSOC);
        $conn->close();
        json_response(['success' => true, 'suggestions' => $suggestions]);
    } catch (mysqli_sql_exception $e) {
        error_log('AJAX class suggestions failed: ' . $e->getMessage());
        json_response(['success' => false, 'message' => 'Unable to load class suggestions right now.'], 500);
    }
}

$sql = 'SELECT fc.id, fc.name, fc.description, fc.price, fc.image_path,
               t.id AS trainer_id, u.full_name AS trainer_name,
               cc.name AS category
        FROM fitness_classes fc
        JOIN class_categories cc ON fc.category_id = cc.id
        LEFT JOIN trainers t ON t.id = fc.trainer_id
        LEFT JOIN users u ON u.id = t.user_id
        WHERE fc.status = "active"';
$params = [];

if ($query !== '') {
    $sql .= ' AND (fc.name LIKE ? OR fc.description LIKE ? OR u.full_name LIKE ?)';
    $pattern = "%$query%";
    array_push($params, $pattern, $pattern, $pattern);
}

if ($categoryId && $categoryId > 0) {
    $sql .= ' AND fc.category_id = ?';
    $params[] = $categoryId;
}

if ($trainer !== '') {
    $sql .= ' AND u.full_name = ?';
    $params[] = $trainer;
}

$sql .= ' ORDER BY fc.id';

try {
    $result = $conn->execute_query($sql, $params);
    $classes = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
    $html = '';
    foreach ($classes as $class) {
        $class['image'] = public_asset_url($class['image_path']);
        unset($class['image_path']);
        $service = $class;
        ob_start();
        include __DIR__ . '/../../components/item_card.php';
        $card = ob_get_clean();
        $html .= "<div class='col-12 col-md-6 col-lg-4'>$card</div>";
    }
    $conn->close();

    if ($html === '') {
        $html = '<div class="col-12"><div class="alert alert-info">No classes match your search.</div></div>';
    }

    json_response([
        'success' => true,
        'count' => count($classes),
        'html' => $html,
    ]);
} catch (mysqli_sql_exception $e) {
    error_log('AJAX class search failed: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Unable to search classes right now.'], 500);
}
