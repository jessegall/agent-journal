<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Inputs\Dtos;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Dto;

/**
 * A stop as its driver reports it: the turn that stops, whether the agent already went on once after a refused stop,
 * and the words the agent closed the turn with, which only its terminal shows.
 *
 * @deprecated
 */
final class StopDetail extends Dto
{
    public function __construct(
        #[ExternalId('the driver')]
        public readonly string $turnId,
        public readonly bool $isAfterRefusedStop,
        public readonly string $closingWords,
    ) {}

    public function hasClosingWords(): bool
    {
        return $this->closingWords !== '';
    }
}
