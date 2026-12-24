<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\JournalLinks\Commands\EndJournalLink\EndJournalLinkCommand;
use Domain\JournalLinks\Commands\NoteFailedExchange\NoteFailedExchangeCommand;
use Domain\JournalLinks\Commands\ReceiveExchange\ReceiveExchangeCommand;
use Domain\JournalLinks\Data\Contract\ExchangeData;
use Domain\JournalLinks\Enums\ExchangeFailure;
use Domain\JournalLinks\Enums\FileCarriage;
use Domain\JournalLinks\Models\JournalLink;
use SensitiveParameter;

/**
 * Asks the host of a link what is new there and tells it what is new here. It is no command, so nothing here waits in
 * the database while the host answers.
 */
final readonly class HostExchanger
{
    public function __construct(
        private CommandBus $commands,
        private ExchangeWriter $writer,
        private JournalLinkClient $client,
        private SecretStorage $secrets,
        private LinkFileCarrier $files,
        private HeldFiles $held,
    ) {}

    /**
     * Asks once, and says whether either side has more, so it is asked again at once. An answer that is lost is asked for
     * again: the host knows by the numbers what it has already.
     */
    public function exchange(string $linkId): bool
    {
        foreach (JournalLink::query()->withHostToAsk()->whereKey($linkId)->option() as $link) {
            if ($link->hasEnded()) {
                $this->tellGoodbye($link);

                return false;
            }

            $question = $this->writer->of($link);
            $key = $this->keyOf($link);
            $sent = $this->files->send($link, $key, $question->changes);

            if ($sent->is(FileCarriage::Paused)) {
                return true;
            }

            $answer = $this->client->exchange(
                $link,
                $key,
                $sent->is(FileCarriage::Failed) ? $question->withoutChanges() : $question,
            );

            if ($answer instanceof ExchangeFailure) {
                $this->commands->dispatch($answer->is(ExchangeFailure::Ended)
                    ? new EndJournalLinkCommand($link->id)
                    : new NoteFailedExchangeCommand($link->id));

                return false;
            }

            if ($sent->is(FileCarriage::Failed)) {
                $this->files->countTries($link, $question->changes);
            }

            return $this->take($link, $key, $answer) || $question->more || $sent->is(FileCarriage::Failed);
        }

        return false;
    }

    /**
     * Takes in what the host answered, once the files that go with it are here; says whether there is more to ask for.
     */
    private function take(JournalLink $link, #[SensitiveParameter] string $key, ExchangeData $answer): bool
    {
        $new = $answer->changesAfter($link->received_number);
        $fetched = $this->files->fetch($link, $key, $new);

        if ($fetched->is(FileCarriage::Failed)) {
            $this->files->countTries($link, $new);
        }

        if ($fetched->isNot(FileCarriage::Done)) {
            return true;
        }

        $this->commands->dispatch(new ReceiveExchangeCommand($link->id, $answer));
        $this->held->drop($link->id, $new);

        return $answer->more;
    }

    /**
     * Tells the host that someone here left, and closes the link once it knows, or after a day without an answer. A
     * chat that was deleted counts as left.
     */
    private function tellGoodbye(JournalLink $link): void
    {
        $answer = $this->client->exchange($link, $this->keyOf($link), $this->writer->goodbye($link));

        if ($answer !== ExchangeFailure::NotReached || $link->isLeftLongAgo()) {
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
