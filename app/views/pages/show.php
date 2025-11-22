// FILE: /app/views/pages/show.php
<div class="container">
    <div class="page-content" style="background: white; padding: 2rem; border-radius: 8px; margin: 2rem 0;">
        <h1><?php echo htmlspecialchars($page['title']); ?></h1>
        <div class="content">
            <?php echo $page['content_html']; ?>
        </div>
    </div>
</div>
