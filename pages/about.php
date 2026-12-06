<?php
$page_title = 'About Us | Fitness Center';
$meta_description = 'Learn about Fitness Center and how our website connects visitors with fitness classes, trainer profiles, and member booking tools.';
require_once __DIR__ . '/../components/header.php';
?>
<main>
    <section class="hero-section">
        <div class="container text-center">
            <h1>About Fitness Center</h1>
            <p class="lead">
                A welcoming place to discover fitness classes, learn about instructors, and build a routine that works for you.
            </p>
            <a href="<?= e(url('public/index.php#class-search')) ?>" class="btn btn-primary">
                Explore Classes
            </a>
        </div>
    </section>

    <section class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <h2>Fitness that fits your life</h2>
                <p>
                    Fitness Center brings class information and trainer profiles together so you can learn what is available
                    before choosing your next workout. Explore the class listings, review the details, and get to know the
                    instructors who lead them.
                </p>
                <p>
                    Members can sign in to manage their membership and book eligible class sessions. Our goal is to make
                    those everyday steps clear and straightforward, whether you are finding a class for the first time or
                    keeping up with your regular routine.
                </p>
            </div>
        </div>
    </section>

    <section class="container pb-5">
        <div class="row g-4">
            <div class="col-md-4">
                <article class="card h-100">
                    <div class="card-body">
                        <h2 class="h5 card-title">Explore classes</h2>
                        <p class="card-text">Search active classes and review their descriptions and trainer information.</p>
                        <a href="<?= e(url('public/index.php#class-search')) ?>" class="card-link">Browse fitness classes</a>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="card h-100">
                    <div class="card-body">
                        <h2 class="h5 card-title">Meet the trainers</h2>
                        <p class="card-text">Visit trainer profiles from class details to learn more about the people leading each class.</p>
                        <a href="<?= e(url('public/index.php#class-search')) ?>" class="card-link">Find a class and trainer</a>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="card h-100">
                    <div class="card-body">
                        <h2 class="h5 card-title">Manage your bookings</h2>
                        <p class="card-text">Members can sign in to check membership status, book eligible sessions, and manage upcoming bookings.</p>
                        <a href="<?= e(url('auth/register.php')) ?>" class="card-link">Create an account</a>
                    </div>
                </article>
            </div>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>
