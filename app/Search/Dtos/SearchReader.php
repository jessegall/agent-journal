<?php

declare(strict_types=1);

namespace App\Search\Dtos;

use App\Actors\ActorReference;
use App\Search\Enums\SearchSurface;
use Spatie\LaravelData\Dto;

/**
 * Who reads the results of a search and where: the authenticated actor and the surface that asked.
 *
 * @deprecated
 */
final class SearchReader extends Dto
{
    public function __construct(
        public readonly ActorReference $actor,
        public readonly SearchSurface $surface,
    ) {}
}
