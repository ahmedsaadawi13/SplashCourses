// FILE: /app/core/View.php
<?php

class View
{
    private $data = [];
    private $layout = 'layouts/main';

    public function render($view, $data = [], $layout = null)
    {
        $this->data = $data;

        if ($layout !== null) {
            $this->layout = $layout;
        }

        // Extract data to variables
        extract($this->data);

        // Start output buffering
        ob_start();

        // Include the view file
        $viewFile = __DIR__ . '/../views/' . $view . '.php';

        if (file_exists($viewFile)) {
            include $viewFile;
        } else {
            die("View not found: {$view}");
        }

        // Get the content
        $content = ob_get_clean();

        // If no layout, just return content
        if ($this->layout === false || $this->layout === null) {
            echo $content;
            return;
        }

        // Include layout
        $layoutFile = __DIR__ . '/../views/' . $this->layout . '.php';

        if (file_exists($layoutFile)) {
            include $layoutFile;
        } else {
            echo $content;
        }
    }

    public function partial($partial, $data = [])
    {
        extract($data);

        $partialFile = __DIR__ . '/../views/partials/' . $partial . '.php';

        if (file_exists($partialFile)) {
            include $partialFile;
        }
    }
}
