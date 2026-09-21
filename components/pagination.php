<?php

class Pagination
{
    private int $totalRecords;
    private int $currentPage;
    private int $recordsPerPage;
    private string $pageParam;
    private int $totalPages;

    public function __construct(
        int $totalRecords,
        int $currentPage = 1,
        int $recordsPerPage = 8,
        string $pageParam = 'page'
    ) {
        $this->totalRecords = max(0, $totalRecords);
        $this->recordsPerPage = max(1, $recordsPerPage);
        $this->totalPages = max(1, (int) ceil($this->totalRecords / $this->recordsPerPage));
        $this->currentPage = max(1, min($currentPage, $this->totalPages));
        $this->pageParam = $pageParam;
    }

    public function getOffset(): int
    {
        return ($this->currentPage - 1) * $this->recordsPerPage;
    }

    public function getLimit(): int
    {
        return $this->recordsPerPage;
    }

    public function getCurrentPage(): int
    {
        return $this->currentPage;
    }

    public function getTotalPages(): int
    {
        return $this->totalPages;
    }

    public function render(): string
    {
        if ($this->totalRecords === 0) {
            return '';
        }

        $start = $this->getOffset() + 1;
        $end = min(
            $this->getOffset() + $this->recordsPerPage,
            $this->totalRecords
        );

        $html = '<div class="pagination-container">';

        $html .= '<div class="pagination-info">';
        $html .= 'Showing ' . $start . '–' . $end . ' of ' . $this->totalRecords . ' records';
        $html .= '</div>';

        $html .= '<div class="pagination"';
        $html .= ' data-page-param="' . htmlspecialchars($this->pageParam) . '"';
        $html .= ' data-current-page="' . $this->currentPage . '"';
        $html .= ' data-total-pages="' . $this->totalPages . '">';

        $html .= $this->renderButton(
            $this->currentPage - 1,
            '<i class="bi bi-chevron-left"></i>',
            $this->currentPage === 1,
            'Previous'
        );

        for ($i = 1; $i <= $this->totalPages; $i++) {
            if (
                $i === 1 ||
                $i === $this->totalPages ||
                abs($i - $this->currentPage) <= 1
            ) {
                $active = $i === $this->currentPage ? 'active' : '';

                $html .= '<button class="page-number ' . $active . '"';
                $html .= ' data-page="' . $i . '">';
                $html .= $i;
                $html .= '</button>';
            } elseif (
                $i === 2 && $this->currentPage > 4 ||
                $i === $this->totalPages - 1 && $this->currentPage < $this->totalPages - 3
            ) {
                $html .= '<span class="pagination-dots">...</span>';
            }
        }

        $html .= $this->renderButton(
            $this->currentPage + 1,
            '<i class="bi bi-chevron-right"></i>',
            $this->currentPage === $this->totalPages,
            'Next'
        );

        $html .= '</div>';
        $html .= '</div>';

        return $html;
    }

    private function renderButton(
        int $page,
        string $content,
        bool $disabled,
        string $label
    ): string {
        $disabledAttribute = $disabled ? 'disabled' : '';

        return '<button class="pagination-arrow" data-page="' . $page . '" aria-label="' . $label . '" ' . $disabledAttribute . '>'
            . $content .
            '</button>';
    }
}
