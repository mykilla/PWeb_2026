<?php
function render_pagination(int $page, int $pages, array $query = []): string
{
    if ($pages <= 1) return '';
    $out = '<nav aria-label="Navigasi halaman"><ul class="pagination pagination-sm flex-wrap mt-3">';
    for ($i = 1; $i <= $pages; $i++) {
        $href = '?' . http_build_query($query + ['page' => $i]);
        $active = $i === $page ? ' active' : '';
        $out .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($href) . '">' . $i . '</a></li>';
    }
    return $out . '</ul></nav>';
}
