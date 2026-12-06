<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockSource;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Resolvers\DockEntryResolver;
use Domain\Chat\Support\DockRequests;

final readonly class DockSourceHandler extends ChatCommandHandler
{
    public function __construct(
        private DockRequests $requests,
        #[Resolver(lock: true)]
        private DockEntryResolver $dockEntryResolver,
    ) {}

    /**
     * Docks the source, or answers the entry it has there already; the locked chat keeps two docks of
     * one source to one row.
     */
    public function handle(DockSourceCommand $command): DockResult
    {
        $inbox = $this->requests->lockedInbox($command->chat);
        $source = $command->source;
        $this->requests->assertReadable($source, $command->presentation);
        $found = $this->dockEntryResolver->inInboxForSource($inbox, $source)->optional()->resolve();

        if ($found->isDefined()) {
            $existing = $found->get();

            return DockResult::of(DockOutcome::Present, $existing->id);
        }

        $sourceOwner = $this->requests->ownerOf($source);

        $entry = DockEntry::create(
            $inbox,
            $source,
            $sourceOwner,
            $command->presentation,
            $command->dispatchedBy(),
        );

        return DockResult::of(DockOutcome::Added, $entry->id);
    }
}
