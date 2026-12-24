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
use Domain\JournalLinks\Models\JournalLink;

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
            $answer = $this->ask($link, $question);

            if ($answer instanceof ExchangeFailure) {
                $this->commands->dispatch($answer->is(ExchangeFailure::Ended)
                    ? new EndJournalLinkCommand($link->id)
                    : new NoteFailedExchangeCommand($link->id));

                return false;
            }

            $this->commands->dispatch(new ReceiveExchangeCommand($link->id, $answer));

            return $question->more || $answer->more;
        }

        return false;
    }

    /**
     * Tells the host that someone here left, and closes the link once it knows, or after a day without an answer. A
     * chat that was deleted counts as left.
     */
    private function tellGoodbye(JournalLink $link): void
    {
        $answer = $this->ask($link, $this->writer->goodbye($link));

        if ($answer !== ExchangeFailure::NotReached || $link->isLeftLongAgo()) {
            $this->commands->dispatch(new EndJournalLinkCommand($link->id));
        }
    }

    /**
     * What the host answers, asked with the key of the link.
     */
    private function ask(JournalLink $link, ExchangeData $question): ExchangeData|ExchangeFailure
    {
        $key = $this->secrets->open($link->key_reference->get(), $link->actor_id);

        return $this->client->exchange($link, $key, $question);
    }
}
