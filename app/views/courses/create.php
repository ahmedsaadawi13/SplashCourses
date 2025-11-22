// FILE: /app/views/courses/create.php
<div class="dashboard">
    <h1>Create New Course</h1>

    <form method="POST" action="/courses/create">
        <?php echo CSRF::field(); ?>

        <div class="form-group">
            <label for="title">Course Title *</label>
            <input type="text" id="title" name="title" required class="form-control">
        </div>

        <div class="form-group">
            <label for="subtitle">Subtitle</label>
            <input type="text" id="subtitle" name="subtitle" class="form-control">
        </div>

        <div class="form-group">
            <label for="description_html">Description</label>
            <textarea id="description_html" name="description_html" rows="5" class="form-control"></textarea>
        </div>

        <div class="form-group">
            <label for="level">Level *</label>
            <select id="level" name="level" required class="form-control">
                <option value="beginner">Beginner</option>
                <option value="intermediate">Intermediate</option>
                <option value="advanced">Advanced</option>
            </select>
        </div>

        <div class="form-group">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" class="form-control">
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" name="is_free" value="1"> Free Course
            </label>
        </div>

        <div class="form-group" id="price-field">
            <label for="price_amount">Price (USD)</label>
            <input type="number" id="price_amount" name="price_amount" step="0.01" min="0" value="0" class="form-control">
        </div>

        <button type="submit" class="btn btn-primary">Create Course</button>
        <a href="/courses/manage" class="btn btn-secondary">Cancel</a>
    </form>
</div>
