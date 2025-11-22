// FILE: /app/views/dashboard/student.php
<div class="dashboard">
    <h1>My Learning Dashboard</h1>

    <div class="dashboard-stats">
        <div class="stat-card">
            <h3><?php echo count($enrollments); ?></h3>
            <p>Enrolled Courses</p>
        </div>
        <div class="stat-card">
            <h3><?php echo count($certificates); ?></h3>
            <p>Certificates Earned</p>
        </div>
    </div>

    <section class="dashboard-section">
        <h2>My Courses</h2>

        <?php if (empty($enrollments)): ?>
            <div class="empty-state">
                <p>You haven't enrolled in any courses yet.</p>
                <a href="/demo/courses" class="btn btn-primary">Browse Courses</a>
            </div>
        <?php else: ?>
            <div class="course-grid">
                <?php foreach ($enrollments as $enrollment): ?>
                    <div class="course-card">
                        <?php if ($enrollment['cover_image_path']): ?>
                            <img src="/<?php echo htmlspecialchars($enrollment['cover_image_path']); ?>" alt="Course">
                        <?php endif; ?>

                        <div class="course-card-body">
                            <h3><?php echo htmlspecialchars($enrollment['title']); ?></h3>
                            <p>Instructor: <?php echo htmlspecialchars($enrollment['instructor_name']); ?></p>

                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $enrollment['progress']['percentage']; ?>%"></div>
                            </div>
                            <p class="text-small"><?php echo $enrollment['progress']['percentage']; ?>% Complete</p>

                            <a href="/courses/<?php echo $enrollment['course_id']; ?>/lessons/first" class="btn btn-primary">Continue Learning</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if (!empty($certificates)): ?>
    <section class="dashboard-section">
        <h2>My Certificates</h2>
        <div class="certificates-list">
            <?php foreach ($certificates as $cert): ?>
                <div class="certificate-item">
                    <h4><?php echo htmlspecialchars($cert['course_title']); ?></h4>
                    <p>Issued: <?php
                        require_once __DIR__ . '/../../helpers/DateTimeHelper.php';
                        echo DateTimeHelper::format($cert['issued_at']);
                    ?></p>
                    <a href="/certificate/<?php echo htmlspecialchars($cert['certificate_code']); ?>" class="btn btn-secondary" target="_blank">View Certificate</a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
