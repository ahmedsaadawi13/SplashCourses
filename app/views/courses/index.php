// FILE: /app/views/courses/index.php
<div class="container">
    <div class="page-header">
        <h1>All Courses</h1>
    </div>

    <div class="course-filters">
        <form method="GET" class="filter-form">
            <input type="text" name="search" placeholder="Search courses..." value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>" class="form-control">

            <select name="category" class="form-control">
                <option value="">All Categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" <?php echo ($filters['category_id'] ?? '') == $category['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="level" class="form-control">
                <option value="">All Levels</option>
                <option value="beginner" <?php echo ($filters['level'] ?? '') == 'beginner' ? 'selected' : ''; ?>>Beginner</option>
                <option value="intermediate" <?php echo ($filters['level'] ?? '') == 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                <option value="advanced" <?php echo ($filters['level'] ?? '') == 'advanced' ? 'selected' : ''; ?>>Advanced</option>
            </select>

            <button type="submit" class="btn btn-primary">Filter</button>
        </form>
    </div>

    <?php if (empty($courses)): ?>
        <div class="empty-state">
            <p>No courses found matching your criteria.</p>
        </div>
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

                        <a href="/<?php echo htmlspecialchars($tenant['code']); ?>/courses/<?php echo htmlspecialchars($course['slug']); ?>" class="btn btn-primary">View Course</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
