<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * The texts a layout, or a page drawn on the list page layout, writes itself instead of taking them from the page
 * object the server sends.
 */
final readonly class PageTextScan
{
    private const string LIST_PAGE_LAYOUT = '<ListPageLayout';

    public function __construct(private string $root) {}

    /**
     * Every text such a file writes, as "file:line writes "text"".
     *
     * @return list<string>
     */
    public function faults(): array
    {
        $faults = [];

        foreach ($this->judgedFiles() as $path) {
            $texts = [...FrontendTextScan::inTemplate($path), ...FrontendTextScan::inScript($path)];

            foreach ($texts as $text) {
                $file = substr($text->file, strlen($this->root) + 1);
                $faults[] = "{$file}:{$text->line} writes \"{$text->text}\"";
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * The layouts, and the pages drawn on the list page layout; a page's partials are components and keep their texts.
     *
     * @return list<string>
     */
    private function judgedFiles(): array
    {
        $judged = [];

        foreach (new FrontendFileList($this->root)->paths(['vue']) as $path) {
            $isLayout = str_contains($path, '/resources/js/layouts/');
            $isTopbar = preg_match('~/components/shell/(AppTopbar|ProjectMenu|TopbarSearch)\.vue$~', $path) === 1;
            $isPage = str_contains($path, '/pages/') && ! str_contains($path, '/partials/');
            $markup = (string) file_get_contents($path);
            $usesListPageLayout = str_contains($markup, self::LIST_PAGE_LAYOUT);
            $usesReaderPage = str_contains($markup, '<Reader :page=');

            if ($isLayout || $isTopbar || ($isPage && ($usesListPageLayout || $usesReaderPage))) {
                $judged[] = $path;
            }
        }

        return $judged;
    }
}
