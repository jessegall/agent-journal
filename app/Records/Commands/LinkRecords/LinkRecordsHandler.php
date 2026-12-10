<?php

declare(strict_types=1);

namespace App\Records\Commands\LinkRecords;

use App\Bus\Contracts\CommandHandler;
use App\Records\Concerns\LocksRecordPairs;
use App\Records\LinkTypeRegistry;
use App\Records\Models\Link;
use App\Resolvers\Records\LinkResolver;
use App\Support\Resolver\Attributes\Many;
use Illuminate\Support\Collection;

/**
 * Links the source to the target, both locked; the policy decided the actor may. Linking again changes nothing.
 *
 * @deprecated
 */
final readonly class LinkRecordsHandler implements CommandHandler
{
    use LocksRecordPairs;

    /**
     * @param  LinkResolver<Collection<int, Link>>  $links
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private LinkResolver $links,

        // ----------[ Dependencies ]----------

        private LinkTypeRegistry $linkTypes,

    ) {}

    public function handle(LinkRecordsCommand $command): void
    {
        [$from, $to] = $this->lockedPair($command->records);

        if (! $this->links->betweenKeys($command->records->source, $command->records->target)->exists()) {
            Link::createForModels($from, $to);
        }
    }
}
