<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockSource;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Resolvers\DockEntryResolver;
use Domain\Chat\Support\DockRequests;

final readonly class UndockSourceHandler extends ChatCommandHandler
{
    public function __construct(
        private DockRequests $requests,
        #[Resolver(lock: true)]
        private DockEntryResolver $dockEntryResolver,
    ) {}

    /**
     * Removes the entry when it docks that source in this chat; any other id is answered as nothing to
     * act on, without saying why.
     */
    public function handle(UndockSourceCommand $command): DockResult
    {
        $inbox = $this->requests->lockedInbox($command->chat);
        $source = $command->source;
        $this->requests->assertReadable($source);
        $found = $this->dockEntryResolver->inInboxWithIdForSource($inbox, $command->entryId, $source)->optional()->resolve();

        if ($found->isEmpty()) {
            return DockResult::unavailable();
        }

        $entry = $found->get();

        $entry->remove();

        return DockResult::of(DockOutcome::Removed, $command->entryId);
    }
}
