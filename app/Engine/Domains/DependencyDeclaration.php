<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Exceptions\DependencyRefused;

/**
 * The other domains a domain stands on: those it cannot work without, and those it has something extra for.
 */
final readonly class DependencyDeclaration
{
    /**
     * @param  list<class-string<Domain>>  $required  the domain is off while one of these is
     * @param  list<class-string<Domain>>  $optional  the classes marked for one of these are left out while it is off
     *
     * @throws DependencyRefused
     */
    public function __construct(
        public array $required = [],
        public array $optional = [],
    ) {
        $counts = array_count_values([...$required, ...$optional]);
        $repeated = array_find_key($counts, static fn (int $count): bool => $count > 1);

        throw_if($repeated !== null, DependencyRefused::namedTwice((string) $repeated));
    }
}
