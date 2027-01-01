<?php

declare(strict_types=1);

namespace Domain\Code\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * Sends the answer to the question, with the name of the read that asked it.
     *
     * @param  string  $viewerId
     * @param  FilesPlace  $place
     * @param  ProjectQuestion  $question
     * @param  ProjectAnswer  $answer
     * @param  Option<string>  $readName
     */
    public function send(
        string $viewerId,
        FilesPlace $place,
        ProjectQuestion $question,
        ProjectAnswer $answer,
        Option $readName = new None(),
    ): void {
        $data = CodeAnswerData::answering($question, $answer);
        $shown = new CodeAnswerShown([$viewerId], $place->key(), $data, $readName);

        if (! $shown->isWhole()) {
            $this->kept->keep($place, $question, $shown->answer, $readName);
        }

        $this->events->dispatch($shown);
    }
}
