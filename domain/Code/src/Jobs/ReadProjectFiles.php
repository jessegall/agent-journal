<?php

declare(strict_types=1);

namespace Domain\Code\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Code\Jobs\Concerns\WaitsForReader;
use Domain\Code\Support\AnswerSender;
use Domain\Projects\Contracts\ProjectFileReader;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\ProjectReadRefusal;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Reads the folders and files an editor asked for and sends each to the person who asked. What is left after a while, or
 * has to wait, goes on as a new job. A program still starting, or a service that is down, is tried again for a while.
 */
final class ReadProjectFiles implements BusMessage, ShouldQueue
{
    use WaitsForReader;

    /**
     * How long one job begins another question; the last one can take some seconds more.
     */
    public const int WORK_SECONDS = 20;

    /**
     * @param  FilesPlace  $place
     * @param  string  $viewerId
     * @param  list<ProjectQuestion>  $questions
     * @param  bool  $fetchesAgain  whether a person asked to fetch the program again
     * @param  Option<string>  $readName  what the editor called this read
     */
    public function __construct(
        public readonly FilesPlace $place,
        public readonly string $viewerId,
        public readonly array $questions,
        public readonly bool $fetchesAgain = false,
        public readonly Option $readName = new None(),
    ) {}

    /**
     * Reads one after the other. The first question tells whether the files can be read at all.
     */
    public function handle(ProjectFileReader $files, AnswerSender $sender, Dispatcher $jobs): void
    {
        $end = now()->addSeconds(self::WORK_SECONDS);

        if ($this->fetchesAgain && $this->attempts() <= 1) {
            $files->fetchProgramAgain();
        }

        foreach ($this->questions as $number => $question) {
            if ($number > 0 && now()->greaterThanOrEqualTo($end)) {
                $this->handOn($jobs, $number);

                return;
            }

            $answer = $this->answerTo($files, $question);
            $mustWait = $answer->isPreparing() || $answer->isServiceUnreachable();

            // A job is tried again whole, so what was sent already is left out of the one that waits.
            if ($number > 0 && $mustWait) {
                $this->handOn($jobs, $number);

                return;
            }

            if ($answer->isPreparing()) {
                $this->waitForProgram($sender, $answer->afterWaiting->getOrElse($this->place->refusalWhileAway()));

                return;
            }

            if ($answer->isServiceUnreachable()) {
                $this->waitForService($sender);

                return;
            }

            $sender->send($this->viewerId, $this->place, $question, $answer, $this->readName);
        }
    }

    /**
     * The answer to one question; a fault of the reader is reported and refuses that question alone.
     */
    private function answerTo(ProjectFileReader $files, ProjectQuestion $question): ProjectAnswer
    {
        $unreadable = ProjectAnswer::refused(ProjectReadRefusal::Unreadable);

        return rescue(fn (): ProjectAnswer => $files->read($this->place, $question), $unreadable);
    }

    /**
     * Leaves the questions from that one on to a new job.
     */
    private function handOn(Dispatcher $jobs, int $from): void
    {
        $rest = array_slice($this->questions, $from);

        $jobs->dispatch(new self($this->place, $this->viewerId, $rest, readName: $this->readName));
    }

    /**
     * Gives every question the same reason why there is no answer.
     */
    private function refuseAll(AnswerSender $sender, ProjectReadRefusal $refusal): void
    {
        foreach ($this->questions as $question) {
            $refused = ProjectAnswer::refused($refusal);

            $sender->send($this->viewerId, $this->place, $question, $refused, $this->readName);
        }
    }
}
