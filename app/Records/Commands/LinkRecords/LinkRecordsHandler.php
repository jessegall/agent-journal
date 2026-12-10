<?php

declare(strict_types=1);

namespace App\Records\Commands\LinkRecords;

use App\Bus\Contracts\CommandHandler;
use App\Records\Concerns\LocksRecordPairs;
use App\Records\LinkTypeRegistry;
use App\Records\Models\Link;
use App\Resolvers\Records\LinkResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Links the source to the target, both locked; the policy decided the actor may. Linking again changes nothing.
 */
final readonly class LinkRecordsHandler implements CommandHandler
{
    use LocksRecordPairs;

    /**
     * @param  LinkResolver<Collection<int, Link>>  $links
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(LinkResolver::BETWEEN_KEYS, 'records.source', 'records.target')]
        private LinkResolver $links,

        // ----------[ Dependencies ]----------

        private LinkTypeRegistry $linkTypes,

    ) {}

    public function handle(LinkRecordsCommand $command): void
    {
        [$from, $to] = $this->lockedPair($command->records);

        if (! $this->links->exists()) {
            Link::createForModels($from, $to);
        }
    }
}
