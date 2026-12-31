<?php

declare(strict_types=1);

namespace Domain\Code\Support;

use Domain\Code\Broadcasts\CodeAnswerShown;
use Domain\Code\Data\CodeAnswerData;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends an answer about a project to the person who asked, and keeps one that is too big to send.
 */
final readonly class AnswerSender
{
    public function __construct(
        private KeptAnswers $kept,
        private Dispatcher $events,
    ) {}

    /**
     * Sends the answer to the question.
     */
    public function send(string $viewerId, FilesPlace $place, ProjectQuestion $question, ProjectAnswer $answer): void
    {
        $shown = new CodeAnswerShown([$viewerId], $place->key(), CodeAnswerData::answering($question, $answer));

        if (! $shown->isWhole()) {
            $this->kept->keep($place, $question, $shown->answer);
        }

        $this->events->dispatch($shown);
    }
}
