// FILE: /app/views/courses/manage.php
<div class="dashboard">
    <div class="section-header">
        <h1>Manage Courses</h1>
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
                        <th>Title</th>
                        <th>Status</th>
                        <th>Level</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    require_once __DIR__ . '/../../helpers/ContentHelper.php';
                    foreach ($courses as $course):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($course['title']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $course['status']; ?>">
                                    <?php echo ucfirst($course['status']); ?>
                                </span>
                            </td>
                            <td><?php echo ucfirst($course['level']); ?></td>
                            <td><?php echo $course['is_free'] ? 'Free' : ContentHelper::formatCurrency($course['price_amount']); ?></td>
                            <td>
                                <a href="/courses/<?php echo $course['id']; ?>/edit" class="btn btn-sm btn-secondary">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
