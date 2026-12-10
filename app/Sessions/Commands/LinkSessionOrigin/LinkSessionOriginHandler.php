<?php

declare(strict_types=1);

namespace App\Sessions\Commands\LinkSessionOrigin;

use App\Bus\Contracts\CommandHandler;
use App\Records\Concerns\LocksRecordPairs;
use App\Records\LinkTypeRegistry;
use App\Records\Models\Link;
use App\Resolvers\Records\LinkResolver;
use App\Support\Resolver\Attributes\Many;
use Illuminate\Support\Collection;

/**
 * Links the record, locked, to its session unless they are linked already; the session is never loaded.
 *
 * @deprecated
 */
final readonly class LinkSessionOriginHandler implements CommandHandler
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

    public function handle(LinkSessionOriginCommand $command): void
    {
        $record = $this->lockedRecord($command->record);

        $origin = $command->origin;

        if (! $this->links->betweenKeys($command->record, $command->origin)->exists()) {
            Link::createForKey($record, $origin->type, $origin->id);
        }
    }
}
