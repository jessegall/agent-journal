<?php

declare(strict_types=1);

namespace App\Problems\Dtos;

use Spatie\LaravelData\Dto;

/**
 * The pair conversation a problem was handed to: its inbox and the route that opens it.
 */
final class ProblemHandoffConversation extends Dto
{
    public function __construct(
        public readonly string $inboxId,
        public readonly string $url,
    ) {}
}
