<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordNarration;

use App\Bus\Command;

/**
 * @extends Command<null>
 */
final readonly class RecordNarrationCommand extends Command
{
    public function __construct(public string $text) {}
}
