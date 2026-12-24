<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\DropJoining;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Jobs\EraseLinkKey;
use Domain\JournalLinks\Models\JournalLink;
use Generator;

#[Handles(DropJoiningCommand::class)]
final readonly class DropJoiningHandler extends CommandHandler
{
    /**
     * Removes the link while it still waits for the other journal.
     *
     * @param  JournalLink  $link
     * @return Generator<mixed, EraseLinkKey>
     */
    public function handle(JournalLink $link): Generator
    {
        if ($link->state->isNot(JournalLinkStatus::Joining)) {
            return;
        }

        $link->delete();

        foreach ($link->key_reference as $reference) {
            yield new EraseLinkKey($reference);
        }
    }
}
