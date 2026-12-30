<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Comments\Commands\TellAgentsOfComments\TellAgentsOfCommentsCommand;
use Override;

/**
 * The writes of the comments for other domains.
 */
final readonly class CommentsApi implements Contracts\CommentsApi
{
    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tellAgentsOf(RecordReference ...$records): void
    {
        $texts = array_map(static fn (RecordReference $record): string => $record->toText(), $records);

        $this->commands->dispatch(new TellAgentsOfCommentsCommand(array_values($texts)));
    }
}
