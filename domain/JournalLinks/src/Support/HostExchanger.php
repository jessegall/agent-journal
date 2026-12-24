<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\JournalLinks\Commands\EndJournalLink\EndJournalLinkCommand;
use Domain\JournalLinks\Commands\NoteFailedExchange\NoteFailedExchangeCommand;
use Domain\JournalLinks\Commands\ReceiveExchange\ReceiveExchangeCommand;
use Domain\JournalLinks\Enums\ExchangeFailure;
use Domain\JournalLinks\Enums\JournalLinkRole;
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
        foreach (JournalLink::query()->openAs(JournalLinkRole::Guest)->whereKey($linkId)->option() as $link) {
            $question = $this->writer->of($link);
            $key = $this->secrets->open($link->key_reference->get(), $link->actor_id);
            $answer = $this->client->exchange($link, $key, $question);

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
}
