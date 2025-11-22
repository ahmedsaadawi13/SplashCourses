// FILE: /app/views/courses/edit.php
<div class="dashboard">
    <h1>Edit Course: <?php echo htmlspecialchars($course['title']); ?></h1>

    <form method="POST" action="/courses/<?php echo $course['id']; ?>/edit">
        <?php echo CSRF::field(); ?>

        <div class="form-group">
            <label for="title">Course Title *</label>
            <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($course['title']); ?>" required class="form-control">
        </div>

        <div class="form-group">
            <label for="subtitle">Subtitle</label>
            <input type="text" id="subtitle" name="subtitle" value="<?php echo htmlspecialchars($course['subtitle'] ?? ''); ?>" class="form-control">
        </div>

        <div class="form-group">
            <label for="description_html">Description</label>
            <textarea id="description_html" name="description_html" rows="5" class="form-control"><?php echo htmlspecialchars($course['description_html'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
            <label for="level">Level *</label>
            <select id="level" name="level" required class="form-control">
                <option value="beginner" <?php echo $course['level'] == 'beginner' ? 'selected' : ''; ?>>Beginner</option>
                <option value="intermediate" <?php echo $course['level'] == 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                <option value="advanced" <?php echo $course['level'] == 'advanced' ? 'selected' : ''; ?>>Advanced</option>
            </select>
        </div>

        <div class="form-group">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" class="form-control">
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" <?php echo $course['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" name="is_free" value="1" <?php echo $course['is_free'] ? 'checked' : ''; ?>> Free Course
            </label>
        </div>

        <div class="form-group">
            <label for="price_amount">Price (USD)</label>
            <input type="number" id="price_amount" name="price_amount" step="0.01" min="0" value="<?php echo $course['price_amount']; ?>" class="form-control">
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="draft" <?php echo $course['status'] == 'draft' ? 'selected' : ''; ?>>Draft</option>
                <option value="published" <?php echo $course['status'] == 'published' ? 'selected' : ''; ?>>Published</option>
                <option value="archived" <?php echo $course['status'] == 'archived' ? 'selected' : ''; ?>>Archived</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Save Changes</button>
        <a href="/courses/manage" class="btn btn-secondary">Cancel</a>
    </form>

    <section class="dashboard-section mt-3">
        <h2>Course Content</h2>
        <p>Total Modules: <?php echo count($modules); ?></p>
        <!-- Module and lesson management would go here -->
    </section>
</div>
