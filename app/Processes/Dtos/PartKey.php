<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use Spatie\LaravelData\Dto;

/**
 * Names one attempt of one part of a run wherever it is reported: the syntax node, the attempt number and the
 * operation it runs. The host and the server agree on it without sharing a database row.
 */
final class PartKey extends Dto
{
    public function __construct(
        public readonly int $node,
        public readonly int $attempt,
        public readonly string $operation,
    ) {}

    public function partId(): string
    {
        return "node-{$this->node}";
    }

    public function name(): string
    {
        return "{$this->partId()}#{$this->attempt}";
    }
}
