<?php

declare(strict_types=1);

namespace App\Domains\Bootstrappers;

use App\Domains\Contracts\DomainBootstrapper;
use App\Domains\DomainEntry;
use App\Records\MorphAliasMap;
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
