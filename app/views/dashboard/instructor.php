// FILE: /app/views/dashboard/instructor.php
<div class="dashboard">
    <h1>Instructor Dashboard</h1>

    <div class="dashboard-stats">
        <div class="stat-card">
            <h3><?php echo $totalCourses; ?></h3>
            <p>Total Courses</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $totalStudents; ?></h3>
            <p>Total Students</p>
        </div>
        <div class="stat-card">
            <h3>$<?php echo number_format($totalRevenue, 2); ?></h3>
            <p>Total Revenue</p>
        </div>
    </div>

    <section class="dashboard-section">
        <div class="section-header">
            <h2>My Courses</h2>
            <a href="/courses/create" class="btn btn-primary">Create New Course</a>
        </div>

        <?php if (empty($courses)): ?>
            <div class="empty-state">
                <p>You haven't created any courses yet.</p>
                <a href="/courses/create" class="btn btn-primary">Create Your First Course</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Course Title</th>
                            <th>Status</th>
                            <th>Students</th>
                            <th>Price</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($course['title']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $course['status']; ?>">
                                        <?php echo ucfirst($course['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $course['student_count'] ?? 0; ?></td>
                                <td>
                                    <?php
                                    require_once __DIR__ . '/../../helpers/ContentHelper.php';
                                    echo $course['is_free'] ? 'Free' : ContentHelper::formatCurrency($course['price_amount']);
                                    ?>
                                </td>
                                <td>
                                    <a href="/courses/<?php echo $course['id']; ?>/edit" class="btn btn-sm btn-secondary">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
