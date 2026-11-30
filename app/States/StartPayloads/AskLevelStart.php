<?php

declare(strict_types=1);

namespace App\States\StartPayloads;

use App\Models\Asks\AskLevel;
use App\States\Contracts\StartPayload;

/**
 * The level of an ask its holder is asked to answer.
 */
final readonly class AskLevelStart implements StartPayload
{
    public function __construct(public AskLevel $level) {}
}
