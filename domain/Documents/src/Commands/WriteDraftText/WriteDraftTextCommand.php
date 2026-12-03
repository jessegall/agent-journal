<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\WriteDraftText;

use App\Bus\Command;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Support\DraftText;

/**
 * Writes a whole draft text into an open draft as one edit; only an action that opened the draft runs it.
 *
 * @extends Command<DraftReference>
 */
final readonly class WriteDraftTextCommand extends Command
{
    public function __construct(public DraftTarget $target, public DraftText $text) {}
}
