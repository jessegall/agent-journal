<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\EndJournalLink;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Jobs\EraseLinkKey;
use Domain\JournalLinks\Models\JournalLink;
use Generator;

#[Handles(EndJournalLinkCommand::class)]
final readonly class EndJournalLinkHandler extends CommandHandler
{
    /**
     * Ends the link, when nobody here left it before, and erases its key.
     *
     * @param  JournalLink  $link
     * @param  LinkEnding  $why
     * @return Generator<mixed, EraseLinkKey>
     */
    public function handle(JournalLink $link, LinkEnding $why): Generator
    {
        $references = $link->key_reference;

        $link->end($why);

        foreach ($references as $reference) {
            yield new EraseLinkKey($reference);
        }
    }
}
