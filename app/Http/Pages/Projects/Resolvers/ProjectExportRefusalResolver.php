<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\Resolver;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;

/**
 * Why the updater last refused the folders the owner asked for, or nothing while it binds every one.
 *
 * @extends Resolver<string|null>
 */
final class ProjectExportRefusalResolver extends Resolver
{
    public function __construct(
        private readonly Files $files,
        #[Config('project-exports.refusal')]
        private readonly string $refusal,
    ) {}

    public function resolve(): string|null
    {
        $path = FilePath::in(RootFolder::Project, $this->refusal);

        return $this->files->readWhenPresent($path)->getOrElse(null);
    }
}
