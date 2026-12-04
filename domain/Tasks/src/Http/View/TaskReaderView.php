<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\View;

use App\Http\Pages\ReaderPage\ReaderPage;
use Domain\Tasks\Data\TaskReaderData;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The task open in the reader, the tab it was opened at, and the brief from the excerpt a search opened it at when it
 * was opened that way.
 */
#[TypeScript]
final class TaskReaderView extends Data
{
    public ReaderPage $reader;

    public function __construct(
        public readonly TaskReaderData $task,
        public readonly string $tab,
        public readonly TaskBriefExcerpt|Optional $excerpt,
    ) {
        $this->reader = ReaderPage::forRecord($this->task->title);
    }
}
