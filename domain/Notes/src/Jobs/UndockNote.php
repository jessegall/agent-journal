<?php

declare(strict_types=1);

namespace Domain\Notes\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Notes\Models\Note;

/**
 * Takes a deleted note out of every dock.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class UndockNote implements Job
{
    public function __construct(public string $noteId) {}

    /**
     * Closes the note's card wherever it is docked.
     */
    public function handle(ChatApi $chat): void
    {
        $chat->undock(RecordReference::to(Note::class, $this->noteId));
    }
}
