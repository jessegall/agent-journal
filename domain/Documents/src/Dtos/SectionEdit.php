<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A draft edit that replaces one section, named by its number or heading, with a body sent or uploaded.
 *
 * @deprecated
 */
final class SectionEdit extends Dto
{
    public function __construct(
        public readonly string $section,
        public readonly string|null $body = null,
        public readonly string|null $uploadId = null,
    ) {}
}
