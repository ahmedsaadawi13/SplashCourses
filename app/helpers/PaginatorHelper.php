// FILE: /app/helpers/PaginatorHelper.php
<?php

class PaginatorHelper
{
    private $total;
    private $perPage;
    private $currentPage;
    private $totalPages;
    private $baseUrl;

    public function __construct($total, $perPage, $currentPage, $baseUrl)
    {
        $this->total = $total;
        $this->perPage = $perPage;
        $this->currentPage = max(1, $currentPage);
        $this->totalPages = ceil($total / $perPage);
        $this->baseUrl = $baseUrl;
    }

    public function render()
    {
        if ($this->totalPages <= 1) {
            return '';
        }

        $html = '<nav class="pagination">';
        $html .= '<ul class="pagination-list">';

        // Previous button
        if ($this->currentPage > 1) {
            $html .= '<li><a href="' . $this->getPageUrl($this->currentPage - 1) . '" class="pagination-link">Previous</a></li>';
        }

        // Page numbers
        $start = max(1, $this->currentPage - 2);
        $end = min($this->totalPages, $this->currentPage + 2);

        if ($start > 1) {
            $html .= '<li><a href="' . $this->getPageUrl(1) . '" class="pagination-link">1</a></li>';
            if ($start > 2) {
                $html .= '<li><span class="pagination-ellipsis">...</span></li>';
            }
        }

        for ($i = $start; $i <= $end; $i++) {
            $activeClass = $i === $this->currentPage ? ' active' : '';
            $html .= '<li><a href="' . $this->getPageUrl($i) . '" class="pagination-link' . $activeClass . '">' . $i . '</a></li>';
        }

        if ($end < $this->totalPages) {
            if ($end < $this->totalPages - 1) {
                $html .= '<li><span class="pagination-ellipsis">...</span></li>';
            }
            $html .= '<li><a href="' . $this->getPageUrl($this->totalPages) . '" class="pagination-link">' . $this->totalPages . '</a></li>';
        }

        // Next button
        if ($this->currentPage < $this->totalPages) {
            $html .= '<li><a href="' . $this->getPageUrl($this->currentPage + 1) . '" class="pagination-link">Next</a></li>';
        }

        $html .= '</ul>';
        $html .= '</nav>';

        return $html;
    }

    private function getPageUrl($page)
    {
        $separator = strpos($this->baseUrl, '?') !== false ? '&' : '?';
        return $this->baseUrl . $separator . 'page=' . $page;
    }

    public function getOffset()
    {
        return ($this->currentPage - 1) * $this->perPage;
    }

    public function getLimit()
    {
        return $this->perPage;
    }
}
