<?php

declare(strict_types=1);

namespace App\Notifications\Data;

use Spatie\LaravelData\Dto;

/**
 * The work a notification opens: a destination key, such as core.questions.question, and the id of the row it names.
 */
final class NotificationTarget extends Dto
{
    public function __construct(
        public readonly string $key,
        public readonly string $id,
    ) {}
}
