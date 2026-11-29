<?php

declare(strict_types=1);

namespace App\Problems\Values;

/**
 * The pair conversation a problem was handed to: its inbox and the route that opens it.
 */
final readonly class ProblemHandoffConversation
{
    public function __construct(
        public string $inboxId,
        public string $url,
    ) {}
}
