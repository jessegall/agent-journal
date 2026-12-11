<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\RecordNoteEffect;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<void>
 */
final readonly class RecordNoteEffectCommand extends Command
{
    public function __construct(public string $label) {}
}
