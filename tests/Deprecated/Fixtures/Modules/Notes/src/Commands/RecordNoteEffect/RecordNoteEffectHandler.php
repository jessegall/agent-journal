<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\RecordNoteEffect;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\Notes\Support\NoteEffectRecorder;

final readonly class RecordNoteEffectHandler implements CommandHandler
{
    public function __construct(private NoteEffectRecorder $effects) {}

    public function handle(RecordNoteEffectCommand $command): void
    {
        $this->effects->record($command);
    }
}
