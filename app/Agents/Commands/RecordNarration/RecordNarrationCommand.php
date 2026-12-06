<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordNarration;

use App\Agents\AgentCommand;

/**
 * @extends AgentCommand<null>
 */
final readonly class RecordNarrationCommand extends AgentCommand
{
    public function __construct(public string $text) {}
}
