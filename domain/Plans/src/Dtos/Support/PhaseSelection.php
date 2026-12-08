<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos\Support;

/**
 * The phase a caller asks to read, by its id.
 */
final readonly class PhaseSelection
{
    public function __construct(public string $phaseId) {}
}
