<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\JournalLinks\Commands\EndJournalLink\EndJournalLinkCommand;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Commands\NoteFailedExchange\NoteFailedExchangeCommand;
use Domain\JournalLinks\Commands\ReceiveExchange\ReceiveExchangeCommand;
use Domain\JournalLinks\Data\Contract\ExchangeData;
use Domain\JournalLinks\Enums\ExchangeFailure;
use Domain\JournalLinks\Enums\FileCarriage;
use Domain\JournalLinks\Models\JournalLink;
use SensitiveParameter;

/**
 * Gets from the host of a link what is new there and sends it what is new here. It is no command, so nothing here waits
 * in the database while the host answers.
 */
final readonly class HostExchanger
{
    public function __construct(
        private CommandBus $commands,
        private ExchangeWriter $writer,
        private JournalLinkClient $client,
        private SecretStorage $secrets,
        private LinkFileCarrier $files,
        private LinkFileStore $held,
    ) {}

    /**
     * Exchanges once, and gives whether either side has more, so the next exchange follows at once. A lost answer is
     * requested again: the host sees by the numbers what it has already.
     */
    public function exchange(string $linkId): bool
    {
        foreach (JournalLink::query()->withHostToReach()->whereKey($linkId)->option() as $link) {
            if ($link->hasEnded()) {
                $this->sendGoodbye($link);

                return false;
            }

            $question = $this->writer->of($link);
            $key = $this->keyOf($link);
            $sent = $this->files->send($link, $key, $question->changes);

            if ($sent->is(FileCarriage::Paused)) {
                return true;
            }

            $response = $this->client->exchange($link, $key, self::carriedOf($question, $sent));

            if ($response instanceof ExchangeFailure) {
                $this->commands->dispatch(self::commandAfter($response, $link));

                return false;
            }

            if ($sent->is(FileCarriage::Failed)) {
                $this->files->countTries($link, $question->changes);
            }

            return $this->receive($link, $key, $response) || $question->hasMore || $sent->is(FileCarriage::Failed);
        }

        return false;
    }

    /**
     * The question as it goes: without its changes when their files did not come through.
     */
    private static function carriedOf(ExchangeData $question, FileCarriage $sent): ExchangeData
    {
        if ($sent->is(FileCarriage::Failed)) {
            return $question->withoutChanges();
        }

        return $question;
    }

    /**
     * What a failed exchange needs: the end of a link the host ended, or a count of the try.
     */
    private static function commandAfter(ExchangeFailure $failure, JournalLink $link): JournalLinkCommand
    {
        if ($failure->is(ExchangeFailure::Ended)) {
            return new EndJournalLinkCommand($link->id);
        }

        return new NoteFailedExchangeCommand($link->id);
    }

    /**
     * Takes in what the host answered, once the files that go with it are here; gives whether there is more to get.
     */
    private function receive(JournalLink $link, #[SensitiveParameter] string $key, ExchangeData $response): bool
    {
        $new = $response->changesAfter($link->received_number);
        $fetched = $this->files->fetch($link, $key, $new);

        if ($fetched->is(FileCarriage::Failed)) {
            $this->files->countTries($link, $new);
        }

        if ($fetched->isNot(FileCarriage::Done)) {
            return true;
        }

        $this->commands->dispatch(new ReceiveExchangeCommand($link->id, $response));

        $this->held->drop($link->id, $new);

        return $response->hasMore;
    }

    /**
     * Notifies the host that someone here left, and closes the link once it answered, or after a day without an answer.
     * A chat that was deleted counts as left.
     */
    private function sendGoodbye(JournalLink $link): void
    {
        $response = $this->client->exchange($link, $this->keyOf($link), $this->writer->goodbye($link));

        $isReached = ! $response instanceof ExchangeFailure || $response->isNot(ExchangeFailure::NotReached);

        if ($isReached || $link->isLeftLongAgo()) {
            $this->commands->dispatch(new EndJournalLinkCommand($link->id));
        }
    }

    /**
     * The key this journal shows its host.
     */
    private function keyOf(JournalLink $link): string
    {
        return $this->secrets->open($link->key_reference->get(), $link->actor_id);
    }
}
