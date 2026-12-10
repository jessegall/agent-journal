<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One page of the owner's projects as an agent sees them, and the id the next page starts after, if there is one.
 *
 * @deprecated
 */
final class CataloguePage extends Dto
{
    /**
     * @param  list<array{id: string, label: string, current: bool, folder: string|null}>  $projects
     */
    public function __construct(
        public readonly array $projects,
        #[Ulid]
        public readonly string|null $nextAfterId,
        public readonly int $revision,
    ) {}
}
