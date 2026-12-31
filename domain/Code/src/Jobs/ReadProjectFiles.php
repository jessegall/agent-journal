<?php

declare(strict_types=1);

namespace Domain\Code\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Code\Support\AnswerSender;
use Domain\Projects\Contracts\ProjectFileReader;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\ProjectReadRefusal;
use Illuminate\Container\Container;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Reads the folders and files an editor asked for and sends each to the person who asked. What is left after a while goes
 * on as a new job. While the machine still starts the program that reads them it says so once, and tries again.
 */
final class ReadProjectFiles implements BusMessage, ShouldQueue
{
    use InteractsWithQueue;

    /**
     * How long one job begins another question; the last one can take some seconds more.
     */
    public const int WORK_SECONDS = 20;

    private const int PAUSE_SECONDS = 2;

    /**
     * The line that is for reading files alone.
     */
    public string $connection = 'files';

    /**
     * The first time in a project a container is made too.
     */
    public int $timeout = 120;

    /**
     * How often it tries while a machine prepares; after that the machine counts as away.
     */
    public int $tries = 45;

    /**
     * A fault is no reason to try again: the person can.
     */
    public int $maxExceptions = 1;

    /**
     * @param  FilesPlace  $place
     * @param  string  $viewerId
     * @param  list<ProjectQuestion>  $questions
     */
    public function __construct(
        public readonly FilesPlace $place,
        public readonly string $viewerId,
        public readonly array $questions,
    ) {}

    /**
     * Reads one after the other. The first question tells whether the files can be read at all.
     */
    public function handle(ProjectFileReader $files, AnswerSender $sender, Dispatcher $jobs): void
    {
        $end = now()->addSeconds(self::WORK_SECONDS);

        foreach ($this->questions as $number => $question) {
            if ($number > 0 && now()->greaterThanOrEqualTo($end)) {
                $jobs->dispatch(new self($this->place, $this->viewerId, array_slice($this->questions, $number)));

                return;
            }

            $answer = $files->read($this->place, $question);

            if ($answer->isPreparing()) {
                $this->waitForProgram($sender);

                return;
            }

            $sender->send($this->viewerId, $this->place, $question, $answer);
        }
    }

    /**
     * Says that nothing could be read, so the editor never waits for an answer that does not come.
     */
    public function failed(): void
    {
        $this->refuseAll(Container::getInstance()->make(AnswerSender::class), ProjectReadRefusal::Unreadable);
    }

    /**
     * Tries again in a moment; the first time the person is told, and after the last the machine counts as away.
     */
    private function waitForProgram(AnswerSender $sender): void
    {
        if ($this->attempts() >= $this->tries) {
            $this->refuseAll($sender, $this->place->refusalWhileAway());

            return;
        }

        if ($this->attempts() === 1) {
            $this->refuseAll($sender, ProjectReadRefusal::Preparing);
        }

        $this->release(self::PAUSE_SECONDS);
    }

    /**
     * Gives every question the same reason why there is no answer.
     */
    private function refuseAll(AnswerSender $sender, ProjectReadRefusal $refusal): void
    {
        foreach ($this->questions as $question) {
            $sender->send($this->viewerId, $this->place, $question, ProjectAnswer::refused($refusal));
        }
    }
}
