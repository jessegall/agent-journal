<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\Resolver;
use App\Projects\Project\ProjectExportCatalogue;

/**
 * Why the updater last refused the folders the owner asked for, or nothing while it binds every one.
 *
 * @extends Resolver<string|null>
 */
final class ProjectExportRefusalResolver extends Resolver
{
    public function __construct(private readonly ProjectExportCatalogue $catalogue) {}

    public function resolve(): string|null
    {
        return $this->catalogue->refusal()->getOrElse(null);
    }
}
