<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Drivers\HookResponse;

/**
 * What is kept of a hook call that was answered: the id the journal gave the call, and its answer.
 */
final readonly class HookReceipt
{
    public function __construct(
        public string $hookId,
        public HookResponse $response,
    ) {}
}
