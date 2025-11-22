// FILE: /app/views/courses/show.php
<?php require_once __DIR__ . '/../../helpers/ContentHelper.php'; ?>

<div class="container">
    <div class="course-detail">
        <div class="course-header">
            <?php if ($course['cover_image_path']): ?>
                <img src="/<?php echo htmlspecialchars($course['cover_image_path']); ?>" alt="Course Cover" class="course-cover">
            <?php endif; ?>

            <div class="course-info">
                <h1><?php echo htmlspecialchars($course['title']); ?></h1>

                <?php if ($course['subtitle']): ?>
                    <p class="lead"><?php echo htmlspecialchars($course['subtitle']); ?></p>
                <?php endif; ?>

                <div class="course-meta">
                    <span>By <?php echo htmlspecialchars($course['instructor_name']); ?></span>
                    <span class="badge"><?php echo ucfirst($course['level']); ?></span>
                </div>

                <div class="course-price">
                    <?php if ($course['is_free']): ?>
                        <h2>Free</h2>
                    <?php else: ?>
                        <h2><?php echo ContentHelper::formatCurrency($course['price_amount'], $course['price_currency']); ?></h2>
                    <?php endif; ?>
                </div>

                <?php if ($isEnrolled): ?>
                    <a href="/courses/<?php echo $course['id']; ?>/lessons/first" class="btn btn-success btn-lg">Continue Learning</a>
                <?php else: ?>
                    <a href="/courses/<?php echo $course['id']; ?>/enroll" class="btn btn-primary btn-lg">Enroll Now</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="course-content">
            <section class="course-section">
                <h2>About This Course</h2>
                <div class="course-description">
                    <?php echo $course['description_html']; ?>
                </div>
            </section>

            <section class="course-section">
                <h2>Course Content</h2>
                <div class="curriculum">
                    <?php foreach ($modules as $module): ?>
                        <div class="module">
                            <h3><?php echo htmlspecialchars($module['title']); ?></h3>
                            <?php if ($module['description']): ?>
                                <p><?php echo htmlspecialchars($module['description']); ?></p>
                            <?php endif; ?>

                            <ul class="lesson-list">
                                <?php foreach ($module['lessons'] as $lesson): ?>
                                    <li>
                                        <span class="lesson-icon">
                                            <?php
                                            switch ($lesson['content_type']) {
                                                case 'video': echo '▶'; break;
                                                case 'text': echo '📄'; break;
                                                case 'quiz': echo '✓'; break;
                                                case 'download': echo '⬇'; break;
                                            }
                                            ?>
                                        </span>
                                        <?php echo htmlspecialchars($lesson['title']); ?>
                                        <?php if ($lesson['is_preview']): ?>
                                            <span class="badge badge-success">Preview</span>
                                        <?php endif; ?>
                                        <?php if ($lesson['duration_minutes']): ?>
                                            <span class="duration"><?php echo $lesson['duration_minutes']; ?> min</span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    </div>
</div>
