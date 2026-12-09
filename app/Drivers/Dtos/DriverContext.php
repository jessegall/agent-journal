<?php

declare(strict_types=1);

namespace App\Drivers\Dtos;

use Spatie\LaravelData\Dto;

/**
 * What a kept driver's protocol works with: the session, the generation that runs it, the id of the session the provider
 * resumes, and the model and effort it was started on.
 */
final class DriverContext extends Dto
{
    public function __construct(
        public readonly string $sessionId,
        public readonly string $generation,
        public readonly string $resumeId,
        public readonly string $model,
        public readonly string $effort,
    ) {}
}
