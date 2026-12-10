<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;

/**
 * Why the updater last refused the folders the owner asked for, or nothing while it binds every one.
 *
 * @extends PageDataResolver<string|null>
 */
#[Scoped]
final class ProjectExportRefusalDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly FileService $files,
        #[Config('project-exports.refusal')]
        private readonly string $refusal,
    ) {}

    protected function resolveValue(): string|null
    {
        $path = FilePath::in(RootFolder::Project, $this->refusal);

        return $this->files->readWhenPresent($path)->getOrElse(null);
    }
}
