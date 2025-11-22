// FILE: /app/views/layouts/main.php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SplashCourses - Multi-Tenant LMS</title>
    <?php echo CSRF::meta(); ?>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="/dashboard">SplashCourses</a>
            </div>
            <div class="navbar-menu">
                <?php if (Auth::getInstance()->check()): ?>
                    <?php $user = Auth::getInstance()->user(); ?>
                    <a href="/dashboard">Dashboard</a>
                    <?php if (in_array($user['role'], ['instructor', 'tenant_owner'])): ?>
                        <a href="/courses/manage">My Courses</a>
                    <?php endif; ?>
                    <span>Hello, <?php echo htmlspecialchars($user['name']); ?></span>
                    <a href="/logout">Logout</a>
                <?php else: ?>
                    <a href="/login">Login</a>
                    <a href="/register">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="main-content">
        <div class="container">
            <?php
            $session = Session::getInstance();
            if ($success = $session->flash('success')):
            ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if ($error = $session->flash('error')): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($info = $session->flash('info')): ?>
                <div class="alert alert-info"><?php echo htmlspecialchars($info); ?></div>
            <?php endif; ?>

            <?php echo $content; ?>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> SplashCourses. All rights reserved.</p>
        </div>
    </footer>

    <script src="/assets/js/app.js"></script>
</body>
</html>
