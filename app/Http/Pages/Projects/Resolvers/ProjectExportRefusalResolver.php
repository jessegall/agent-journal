<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\Resolver;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;

/**
 * Why the updater last refused the folders the owner asked for, or nothing while it binds every one.
 *
 * @extends Resolver<string|null>
 */
#[Scoped]
final class ProjectExportRefusalResolver extends Resolver
{
    public function __construct(
        private readonly Files $files,
        #[Config('project-exports.refusal')]
        private readonly string $refusal,
    ) {}

    protected function resolveValue(): string|null
    {
        $path = FilePath::in(RootFolder::Project, $this->refusal);

        return $this->files->readWhenPresent($path)->getOrElse(null);
    }
}
