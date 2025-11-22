// FILE: /app/views/layouts/public.php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($tenant) ? htmlspecialchars($tenant['name']) : 'SplashCourses'; ?></title>
    <?php echo CSRF::meta(); ?>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="/<?php echo isset($tenant) ? htmlspecialchars($tenant['code']) : ''; ?>">
                    <?php echo isset($tenant) ? htmlspecialchars($tenant['name']) : 'SplashCourses'; ?>
                </a>
            </div>
            <div class="navbar-menu">
                <a href="/<?php echo isset($tenant) ? htmlspecialchars($tenant['code']) : ''; ?>/courses">Courses</a>
                <?php if (Auth::getInstance()->check()): ?>
                    <a href="/dashboard">Dashboard</a>
                    <a href="/logout">Logout</a>
                <?php else: ?>
                    <a href="/login">Login</a>
                    <a href="/register">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="main-content">
        <?php echo $content; ?>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo isset($tenant) ? htmlspecialchars($tenant['name']) : 'SplashCourses'; ?>. All rights reserved.</p>
        </div>
    </footer>

    <script src="/assets/js/app.js"></script>
</body>
</html>
