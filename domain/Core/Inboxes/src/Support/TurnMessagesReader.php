<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts;
use Domain\Core\Inboxes\Contracts\TurnMessagesSource;
use Illuminate\Container\Attributes\Singleton;
use Override;

/**
 * Reads which messages the running turn of an agent took, as the enabled domains say.
 */
#[Singleton]
final readonly class TurnMessagesReader implements Contracts\TurnMessagesReader
{
    public function __construct(private Journal $journal) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function takenBy(string $inboxId, string $writerId): Option
    {
        $ids = [];

        foreach ($this->journal->extensions()->implementing(TurnMessagesSource::class)->make() as $source) {
            $taken = $source->takenBy($inboxId, $writerId);

            if ($taken->isEmpty()) {
                return new None();
            }

            array_push($ids, ...$taken->get());
        }

        return new Some(array_values(array_unique($ids)));
    }
}
