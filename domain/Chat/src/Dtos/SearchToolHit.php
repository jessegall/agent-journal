<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One result the journal's search tool listed: the record it found and its title.
 */
final class SearchToolHit extends Dto
{
    public function __construct(
        public readonly string $record = '',
        public readonly string $title = '',
    ) {}
}
