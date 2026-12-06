<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Records\Contracts\RecordDeleted;
use App\Support\Resolver\Attributes\Locked;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Resolvers\DockEntryResolver;
use Domain\Chat\Support\Cards\DockIdentity;

/**
 * A deleted source leaves every chat it was docked in.
 */
#[InCommandTransaction]
final readonly class RemoveDeletedSource implements Listener
{
    /**
     * @param  DockEntryResolver<DockEntry>  $entry
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private DockEntryResolver $entry,

    ) {}

    public function handle(RecordDeleted $fact): void
    {
        $source = new DockIdentity($fact->recordType(), $fact->recordId());

        foreach ($this->entry->forSource($source)->many()->resolve() as $entry) {
            $entry->remove();
        }
    }
}
