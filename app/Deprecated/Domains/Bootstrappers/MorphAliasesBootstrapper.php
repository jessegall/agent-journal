<?php

declare(strict_types=1);

namespace App\Deprecated\Domains\Bootstrappers;

use App\Deprecated\Domains\Contracts\DomainBootstrapper;
use App\Deprecated\Domains\DomainEntry;
use App\Deprecated\Records\MorphAliasMap;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Adds the domain's models to the morph map under the aliases their place gives (MorphAliasMap).
 *
 * @deprecated
 */
final readonly class MorphAliasesBootstrapper implements DomainBootstrapper
{
    public function __invoke(DomainEntry $domain): void
    {
        $aliases = MorphAliasMap::ofDomain($domain);

        Relation::morphMap($aliases);
    }
}
