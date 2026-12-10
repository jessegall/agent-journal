<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\LinkSessionOrigin;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Records\Concerns\LocksRecordPairs;
use App\Deprecated\Records\LinkTypeRegistry;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Resolvers\Records\LinkResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Illuminate\Support\Collection;
use App\Deprecated\Sessions\Commands\LinkSessionOrigin\LinkSessionOriginCommand;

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
