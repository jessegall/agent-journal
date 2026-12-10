<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use Spatie\LaravelData\Data;

/**
 * One page of the repositories a GitHub account can read, newest updated first, and whether GitHub has another.
 *
 * @deprecated
 */
final class GithubRepositoryPage extends Data
{
    /**
     * @param  list<GithubRepository>  $repositories
     */
    public function __construct(public readonly array $repositories, public readonly bool $hasNextPage) {}
}
