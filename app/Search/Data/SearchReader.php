<?php

declare(strict_types=1);

namespace App\Search\Data;

use App\Search\Enums\SearchSurface;
use App\Support\ActorReference;
use Spatie\LaravelData\Dto;

/**
 * Who reads the results of a search and where: the authenticated actor and the surface that asked.
 */
final class SearchReader extends Dto
{
    public function __construct(
        public readonly ActorReference $actor,
        public readonly SearchSurface $surface,
    ) {}

    public function isAgent(): bool
    {
        return $this->actor->isAgent();
    }
}
