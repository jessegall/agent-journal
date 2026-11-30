<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\View\FileViewFinder;
use InvalidArgumentException;

/**
 * Inertia's page check, answered from the same declarations the client manifest is built from: a declared page's component
 * by its <domain>/<path> name, a controller page by the same name in its domain's page folder, and a core page under
 * resources/js/pages through Laravel's view finder.
 */
final readonly class PageComponents
{
    public function __construct(
        private ClientDeclarations $declarations,
        private FileViewFinder $shellPages,
        private string $root,
    ) {}

    /**
     * The component's file as the Vite entry the page loads, a path from the project root.
     *
     * @throws InvalidArgumentException
     */
    public function entry(string $component): string
    {
        return Str::after($this->find($component), "{$this->root}/");
    }

    /**
     * @throws InvalidArgumentException
     */
    public function find(string $component): string
    {
        foreach ($this->declarations->drawnPages() as $page) {
            if ($page->componentName() === $component) {
                return $page->componentFile;
            }

            if ($page->windowFile !== null && $page->windowComponentName() === $component) {
                return $page->windowFile;
            }
        }

        foreach ($this->declarations->owners() as $owner) {
            $file = "{$owner->scriptFolder}/pages/{$component}.vue";

            if (str_starts_with($component, "{$owner->key}/") && is_file($file)) {
                return $file;
            }
        }

        return $this->shellPages->find($component);
    }
}
