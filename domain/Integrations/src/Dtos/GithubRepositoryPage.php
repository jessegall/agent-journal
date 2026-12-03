<?php

declare(strict_types=1);

namespace Domain\Integrations\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One page of the repositories a GitHub account can read, newest updated first, and whether GitHub has another.
 */
final class GithubRepositoryPage extends Dto
{
    /**
     * @param  list<GithubRepository>  $repositories
     */
    public function __construct(public readonly array $repositories, public readonly bool $hasNextPage) {}
}
