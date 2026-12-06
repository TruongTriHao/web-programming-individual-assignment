<?php
require_once __DIR__ . '/../config/app.php';

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestPath = parse_url(is_string($requestUri) ? $requestUri : '/', PHP_URL_PATH);
$route = is_string($requestPath) ? trim(rawurldecode($requestPath), '/') : '';

$routes = [
    'about' => 'pages/about.php',
    'memberships' => 'user/membership.php',
    'auth/login.php' => 'auth/login.php',
    'auth/logout.php' => 'auth/logout.php',
    'auth/register.php' => 'auth/register.php',
    'admin/bookings/cancel.php' => 'admin/bookings/cancel.php',
    'admin/bookings/index.php' => 'admin/bookings/index.php',
    'admin/bookings/view.php' => 'admin/bookings/view.php',
    'admin/classes/create.php' => 'admin/classes/create.php',
    'admin/classes/delete.php' => 'admin/classes/delete.php',
    'admin/classes/edit.php' => 'admin/classes/edit.php',
    'admin/classes/index.php' => 'admin/classes/index.php',
    'admin/membership_plans/create.php' => 'admin/membership_plans/create.php',
    'admin/membership_plans/edit.php' => 'admin/membership_plans/edit.php',
    'admin/membership_plans/index.php' => 'admin/membership_plans/index.php',
    'admin/membership_plans/toggle.php' => 'admin/membership_plans/toggle.php',
    'admin/memberships/index.php' => 'admin/memberships/index.php',
    'admin/memberships/view.php' => 'admin/memberships/view.php',
    'admin/schedules/create.php' => 'admin/schedules/create.php',
    'admin/schedules/delete.php' => 'admin/schedules/delete.php',
    'admin/schedules/edit.php' => 'admin/schedules/edit.php',
    'admin/schedules/index.php' => 'admin/schedules/index.php',
    'admin/trainers/create.php' => 'admin/trainers/create.php',
    'admin/trainers/edit.php' => 'admin/trainers/edit.php',
    'admin/trainers/index.php' => 'admin/trainers/index.php',
    'admin/users/index.php' => 'admin/users/index.php',
    'admin/users/toggle_status.php' => 'admin/users/toggle_status.php',
    'admin/users/view.php' => 'admin/users/view.php',
    'pages/book_class.php' => 'pages/book_class.php',
    'pages/item_details.php' => 'pages/item_details.php',
    'pages/trainer_profile.php' => 'pages/trainer_profile.php',
    'trainer/class_edit.php' => 'trainer/class_edit.php',
    'trainer/dashboard.php' => 'trainer/dashboard.php',
    'trainer/profile.php' => 'trainer/profile.php',
    'trainer/profile_edit.php' => 'trainer/profile_edit.php',
    'user/bookings.php' => 'user/bookings.php',
    'user/cancel_booking.php' => 'user/cancel_booking.php',
    'user/dashboard.php' => 'user/dashboard.php',
    'user/membership.php' => 'user/membership.php',
    'user/profile.php' => 'user/profile.php',
];

if ($route !== '' && $route !== 'index.php') {
    if (!isset($routes[$route])) {
        http_response_code(404);
        exit('Page not found.');
    }

    require __DIR__ . '/../' . $routes[$route];
    exit;
}

require_once __DIR__ . '/../config/db.php';

$sql = "SELECT fc.id, fc.name, fc.description, fc.price, fc.image_path,
               u.full_name AS trainer_name, cc.name category
        FROM fitness_classes fc
        JOIN class_categories cc
        ON fc.category_id = cc.id
        LEFT JOIN trainers t ON t.id = fc.trainer_id
        LEFT JOIN users u ON u.id = t.user_id
        WHERE fc.status = 'active'
        ORDER BY fc.id";

$services = [];

try {
    $result = $conn->execute_query($sql);
    while ($row = $result->fetch_assoc()) {
        $row['image'] = public_asset_url($row['image_path']);
        unset($row['image_path']);
        $services[] = $row;
    }
    $result->free();
} catch (mysqli_sql_exception $e) {
    error_log('Class listing query failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to load fitness classes right now.');
}

$conn->close();

$categories = [];
$trainers = [];
require __DIR__ . '/../config/db.php';
$categoryResult = $conn->execute_query('SELECT id, name FROM class_categories ORDER BY name');
$categories = $categoryResult->fetch_all(MYSQLI_ASSOC);
$categoryResult->free();
$trainerResult = $conn->execute_query(
    'SELECT DISTINCT u.full_name AS trainer_name
     FROM fitness_classes fc
     JOIN trainers t ON t.id = fc.trainer_id
     JOIN users u ON u.id = t.user_id
     WHERE fc.status = "active" AND t.status = "active"
     ORDER BY u.full_name'
);
$trainers = $trainerResult->fetch_all(MYSQLI_ASSOC);
$trainerResult->free();
$conn->close();

$page_title = 'Fitness Classes and Memberships | Fitness Center';
$meta_description = 'Explore fitness classes, compare membership options, and find a workout that fits your goals at Fitness Center.';
require_once __DIR__ . '/../components/header.php';
?>
<section class="hero-section">
    <div class="container text-center">
        <h1>FITNESS CENTER</h1>
        <p class="lead">
            Transform your body and achieve your fitness goals.
        </p>
        <a href="<?= e(url('user/membership.php')) ?>" class="btn btn-primary">
            Explore Memberships
        </a>
    </div>
</section>
<section id="class-search" class="py-5">
    <div class="container">
        <h2 class="text-center mb-4">
            FITNESS CLASSES & PROGRAMS
        </h2>
        <form id="classFilters" class="row g-2 mb-4" aria-label="Search fitness classes">
            <div class="col-md-5">
                <label class="visually-hidden" for="classQuery">Search by name or trainer</label>
                <div class="class-autocomplete">
                    <input class="form-control" id="classQuery" name="q" placeholder="Search by class or trainer"
                        role="combobox" aria-autocomplete="list" aria-expanded="false" aria-haspopup="listbox"
                        aria-controls="classSuggestions" autocomplete="off"
                        data-search-url="<?= e(url('public/api/classes.php')) ?>">
                    <ul class="class-suggestions" id="classSuggestions" role="listbox" aria-label="Class suggestions"
                        hidden></ul>
                </div>
            </div>
            <div class="col-md-3">
                <label class="visually-hidden" for="categoryFilter">Category</label>
                <select class="form-select" id="categoryFilter" name="category_id">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category['id']) ?>"><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="visually-hidden" for="trainerFilter">Trainer</label>
                <select class="form-select" id="trainerFilter" name="trainer">
                    <option value="">All trainers</option>
                    <?php foreach ($trainers as $trainer): ?>
                        <option value="<?= e($trainer['trainer_name']) ?>"><?= e($trainer['trainer_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <button class="btn btn-secondary w-100" type="reset">Clear</button>
            </div>
        </form>
        <div id="classSearchStatus" class="small text-muted mb-3" aria-live="polite"></div>
        <div id="classResults" class="row g-4">
            <?php foreach ($services as $service): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <?php include __DIR__ . '/../components/item_card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<section class="py-5 bg-light">
    <div class="container">
        <h2>Visit Our Fitness Center</h2>
        <p>Fitness Center, Ho Chi Minh City, Vietnam</p>
        <div class="map-container">
            <iframe title="Map showing Fitness Center in Ho Chi Minh City"
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3919.4659597346676!2d106.68950477458418!3d10.775579589373196!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752f3a36539227%3A0x91afc8989987e3a4!2zQ0xCIEZpdG5lc3MgVCZWIC0gcGjDsm5nIHThuq1wIEd5bSBwaMaw4budbmcgQuG6v24gVGjDoG5o!5e0!3m2!1sen!2s!4v1795352940693!5m2!1sen!2s"
                allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>