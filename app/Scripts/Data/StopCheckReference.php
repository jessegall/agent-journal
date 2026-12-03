<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use Spatie\LaravelData\Dto;

/**
 * An opaque reference to one stop attempt, the only way another area names it: it carries no session field.
 */
final class StopCheckReference extends Dto
{
    public function __construct(public readonly string $attemptId) {}
}
