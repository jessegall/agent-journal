<?php

declare(strict_types=1);

namespace App\Notifications\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * What a target resolver answers for a target the actor may still see: its plain-text title and its address.
 */
final class NotificationLink extends Dto
{
    public function __construct(
        public readonly string $title,
        public readonly string $url,
        #[Ulid]
        public readonly string|null $projectId = null,
    ) {}
}
