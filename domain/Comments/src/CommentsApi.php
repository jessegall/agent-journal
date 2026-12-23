<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Records\RecordReference;
use Domain\Comments\Commands\TellAgentsOfComments\TellAgentsOfCommentsCommand;
use Override;

/**
 * The writes of the comments for other domains.
 */
final readonly class CommentsApi implements Contracts\CommentsApi, DomainApi
{
    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tellAgentsOf(RecordReference $record): void
    {
        $this->commands->dispatch(new TellAgentsOfCommentsCommand($record->toText()));
    }
}
