<?php

declare(strict_types=1);

namespace Domain\Code\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Code\Data\CodeSearchData;
use Domain\Code\Jobs\Concerns\WaitsForReader;
use Domain\Code\Support\AnswerSender;
use Domain\Code\Support\ProjectSearches;
use Domain\Projects\Contracts\ProjectFileReader;
use Domain\Projects\Data\ProjectNamesData;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\ProjectReadRefusal;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Searches the names, the text or the usages in the files for the person who asked. It asks again while there is more, and stops as soon
 * as the person searches something else or gives up. What was typed is never in the queue.
 */
final class SearchProjectFiles implements BusMessage, ShouldQueue
{
    use WaitsForReader;

    private const int TEXT_MATCHES_ENOUGH = 50;

    private const int USAGES_ENOUGH = 200;

    public function __construct(
        public readonly FilesPlace $place,
        public readonly string $viewerId,
        public readonly string $handle,
    ) {}

    /**
     * Asks and sends what is found, until the list is whole.
     */
    public function handle(
        ProjectFileReader $files,
        ProjectSearches $searches,
        AnswerSender $sender,
        Dispatcher $jobs,
    ): void {
        $end = now()->addSeconds(ReadProjectFiles::WORK_SECONDS);

        foreach ($searches->wanted($this->viewerId, $this->place, $this->handle) as $sought) {
            $left = $this->askOnce($files, $searches, $sender, $sought);

            while ($left->isDefined() && now()->lessThan($end)) {
                $left = $this->askOnce($files, $searches, $sender, $left->get());
            }

            foreach ($left as $later) {
                $searches->goOn($this->viewerId, $later);

                $jobs->dispatch(new self($this->place, $this->viewerId, $this->handle));
            }
        }
    }

    /**
     * Asks once and sends the answer while it is still wanted; gives what is left to ask.
     *
     * @param  ProjectFileReader  $files
     * @param  ProjectSearches  $searches
     * @param  AnswerSender  $sender
     * @param  CodeSearchData  $sought
     * @return Option<CodeSearchData>
     */
    private function askOnce(
        ProjectFileReader $files,
        ProjectSearches $searches,
        AnswerSender $sender,
        CodeSearchData $sought,
    ): Option {
        $question = $sought->question();
        $answer = $files->read($this->place, $question);

        // A search that was replaced or given up while the reader worked gets nothing.
        if ($searches->wanted($this->viewerId, $this->place, $this->handle)->isEmpty()) {
            return new None();
        }

        if ($answer->isPreparing()) {
            $this->waitForProgram($sender, $answer->afterWaiting->getOrElse($this->place->refusalWhileAway()));

            return new None();
        }

        if ($answer->isServiceUnreachable()) {
            $this->waitForService($sender);

            return new None();
        }

        $sender->send($this->viewerId, $this->place, $question, $answer);

        foreach ($answer->text as $text) {
            $found = $sought->found + count($text->matches);

            return $this->rest($sought, $found, self::TEXT_MATCHES_ENOUGH, $text->isReading, $text->next);
        }

        foreach ($answer->usages as $usages) {
            $found = $sought->found + count($usages->rows);

            return $this->rest($sought, $found, self::USAGES_ENOUGH, $usages->isReading, $usages->next);
        }

        return Option::when(
            $answer->names->filter(static fn (ProjectNamesData $names): bool => $names->isReading)->isDefined(),
            $sought->goingOn(),
        );
    }

    /**
     * The search where the slice ended, until it has found enough or no file is left.
     *
     * @param  CodeSearchData  $sought
     * @param  int  $found
     * @param  int  $enough
     * @param  bool  $isReading
     * @param  Option<string>  $next
     * @return Option<CodeSearchData>
     */
    private function rest(
        CodeSearchData $sought,
        int $found,
        int $enough,
        bool $isReading,
        Option $next = new None(),
    ): Option {
        if ($found >= $enough) {
            return new None();
        }

        if ($isReading) {
            return new Some($sought->goingOn());
        }

        return $next->map($sought->goingOnAt(?, $found));
    }

    /**
     * {@inheritDoc}
     */
    private function refuseAll(AnswerSender $sender, ProjectReadRefusal $refusal): void
    {
        $question = ProjectQuestion::search($this->handle);

        $sender->send($this->viewerId, $this->place, $question, ProjectAnswer::refused($refusal));
    }
}
