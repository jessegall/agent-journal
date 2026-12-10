<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Support\Str;
use Illuminate\View\FileViewFinder;
use InvalidArgumentException;
use App\Deprecated\Support\ClientDeclarationSet;

/**
 * Inertia's page check, answered from the same declarations the client manifest is built from: a page by its
 * <domain>/<path> name in its domain's page folder, and a core page under resources/js/pages through Laravel's view
 * finder.
 *
 * @deprecated
 */
final readonly class PageComponentValidator
{
    public function __construct(
        private ClientDeclarationSet $declarations,
        private FileViewFinder $shellPages,
        private FileService $files,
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
        foreach ($this->declarations->owners() as $owner) {
            $file = "{$owner->scriptFolder}/pages/{$component}.vue";
            $isOwners = str_starts_with($component, "{$owner->key}/");

            if ($this->hasOwnerComponent($isOwners, $file)) {
                return $file;
            }
        }

        return $this->shellPages->find($component);
    }

    private function hasOwnerComponent(bool $isOwners, string $file): bool
    {
        return $isOwners && $this->files->exists(FilePath::in(RootFolder::Project, Str::after($file, "{$this->root}/")));
    }
}
