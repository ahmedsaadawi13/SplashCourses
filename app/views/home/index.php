// FILE: /app/views/home/index.php
<div class="hero">
    <div class="container">
        <h1>Welcome to <?php echo htmlspecialchars($tenant['name']); ?></h1>
        <p class="lead">Discover amazing courses and start learning today!</p>
        <a href="/<?php echo htmlspecialchars($tenant['code']); ?>/courses" class="btn btn-primary btn-lg">Browse Courses</a>
    </div>
</div>

<section class="section">
    <div class="container">
        <h2>Featured Courses</h2>

        <?php if (empty($courses)): ?>
            <p>No courses available yet. Check back soon!</p>
        <?php else: ?>
            <div class="course-grid">
                <?php
                require_once __DIR__ . '/../../helpers/ContentHelper.php';
                foreach ($courses as $course):
                ?>
                    <div class="course-card">
                        <?php if ($course['cover_image_path']): ?>
                            <img src="/<?php echo htmlspecialchars($course['cover_image_path']); ?>" alt="Course">
                        <?php endif; ?>

                        <div class="course-card-body">
                            <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                            <p><?php echo ContentHelper::excerpt($course['description_html'] ?? '', 100); ?></p>

                            <div class="course-meta">
                                <span class="badge"><?php echo ucfirst($course['level']); ?></span>
                                <span class="price">
                                    <?php echo $course['is_free'] ? 'Free' : ContentHelper::formatCurrency($course['price_amount']); ?>
                                </span>
                            </div>

                            <a href="/<?php echo htmlspecialchars($tenant['code']); ?>/courses/<?php echo htmlspecialchars($course['slug']); ?>" class="btn btn-primary">Learn More</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
