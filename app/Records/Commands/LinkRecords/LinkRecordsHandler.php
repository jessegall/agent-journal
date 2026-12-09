<?php

declare(strict_types=1);

namespace App\Records\Commands\LinkRecords;

use App\Bus\Contracts\CommandHandler;
use App\Records\Concerns\LocksRecordPairs;
use App\Records\LinkTypeRegistry;
use App\Records\Models\Link;
use App\Resolvers\Records\LinkBetweenResolver;

/**
 * Links the source to the target, both locked; the policy decided the actor may. Linking again changes nothing.
 */
final readonly class LinkRecordsHandler implements CommandHandler
{
    use LocksRecordPairs;

    public function __construct(private LinkTypeRegistry $linkTypes) {}

    public function handle(LinkRecordsCommand $command): void
    {
        [$from, $to] = $this->lockedPair($command->records);
        $isLinked = LinkBetweenResolver::of($from, $to)->resolve()->isNotEmpty();

        if (! $isLinked) {
            Link::createForModels($from, $to);
        }
    }
}
