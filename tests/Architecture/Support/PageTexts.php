<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The texts a layout, or a page drawn on the list page layout, writes itself instead of taking them from the page
 * object the server sends.
 */
final readonly class PageTexts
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
            $texts = [...FrontendTexts::inTemplate($path), ...FrontendTexts::inScript($path)];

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

        foreach ($this->vueFiles() as $path) {
            $isLayout = str_contains($path, '/resources/js/layouts/');
            $isPage = str_contains($path, '/pages/') && ! str_contains($path, '/partials/');
            $usesListPageLayout = str_contains((string) file_get_contents($path), self::LIST_PAGE_LAYOUT);

            if ($isLayout || ($isPage && $usesListPageLayout)) {
                $judged[] = $path;
            }
        }

        return $judged;
    }

    /**
     * @return list<string>
     */
    private function vueFiles(): array
    {
        $folders = array_filter([$this->root.'/resources/js', ...glob($this->root.'/domain/*/resources/js') ?: []], is_dir(...));
        $files = [];

        foreach ($folders as $folder) {
            $found = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));

            foreach ($found as $file) {
                $files[] = $file instanceof SplFileInfo && $file->getExtension() === 'vue' ? $file->getPathname() : null;
            }
        }

        return array_values(array_filter($files));
    }
}
