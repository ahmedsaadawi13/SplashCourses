// FILE: /app/views/lessons/show.php
<div class="lesson-viewer">
    <div class="lesson-sidebar">
        <h3><?php echo htmlspecialchars($course['title']); ?></h3>
        <div class="course-progress">
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo $courseProgress['percentage']; ?>%"></div>
            </div>
            <p><?php echo $courseProgress['percentage']; ?>% Complete</p>
        </div>

        <div class="lesson-list">
            <?php foreach ($modules as $module): ?>
                <div class="module-section">
                    <h4><?php echo htmlspecialchars($module['title']); ?></h4>
                    <ul>
                        <?php foreach ($module['lessons'] as $moduleLesson): ?>
                            <li class="<?php echo $moduleLesson['id'] == $lesson['id'] ? 'active' : ''; ?>">
                                <a href="/courses/<?php echo $course['id']; ?>/lessons/<?php echo $moduleLesson['slug']; ?>">
                                    <?php echo htmlspecialchars($moduleLesson['title']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="lesson-content">
        <h1><?php echo htmlspecialchars($lesson['title']); ?></h1>

        <?php if ($lesson['content_type'] == 'video'): ?>
            <div class="video-container">
                <?php if ($lesson['video_url']): ?>
                    <iframe width="100%" height="500" src="<?php echo htmlspecialchars($lesson['video_url']); ?>" frameborder="0" allowfullscreen></iframe>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($lesson['content_type'] == 'text' && $lesson['content_html']): ?>
            <div class="text-content">
                <?php echo $lesson['content_html']; ?>
            </div>
        <?php endif; ?>

        <div class="lesson-actions">
            <button onclick="markLessonComplete(<?php echo $lesson['id']; ?>)" class="btn btn-success">Mark as Complete</button>
        </div>
    </div>
</div>

<style>
.lesson-viewer {
    display: flex;
    gap: 2rem;
}

.lesson-sidebar {
    width: 300px;
    background: white;
    padding: 1.5rem;
    border-radius: 8px;
}

.lesson-content {
    flex: 1;
    background: white;
    padding: 2rem;
    border-radius: 8px;
}

.lesson-list ul {
    list-style: none;
    padding-left: 0;
}

.lesson-list li {
    padding: 0.5rem;
    margin: 0.25rem 0;
}

.lesson-list li.active {
    background-color: #EEF2FF;
    border-radius: 4px;
}

.lesson-list a {
    text-decoration: none;
    color: #333;
}

.video-container {
    margin-bottom: 2rem;
}
</style>
