<?php

declare(strict_types=1);

namespace App\Stacks\StartPayloads;

use App\Models\Asks\AskLevel;
use App\Stacks\Contracts\StartPayload;

/**
 * The level of an ask its holder is asked to answer.
 */
final readonly class AskLevelStart implements StartPayload
{
    public function __construct(public AskLevel $level) {}
}
