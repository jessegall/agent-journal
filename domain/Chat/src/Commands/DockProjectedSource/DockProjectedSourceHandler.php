<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockProjectedSource;

use App\Inboxes\Models\Inbox;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Resolvers\DockEntryResolver;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Database\Eloquent\Relations\Relation;

// ----------[ Resolver Scopes ]----------

#[Scoped(Inbox::class, [
    new IdScope(new EntryValue('command.chatId')),
])]

// ----------[ Class ]----------

final readonly class DockProjectedSourceHandler extends ChatCommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        #[Locked]
        private DockEntryResolver $dockEntryResolver,

    ) {}

    /**
     * Docks the source in the locked chat, or answers the entry it has there already, kept as it was.
     */
    public function handle(DockProjectedSourceCommand $command): string
    {
        $inbox = $this->inbox->resolve();
        $found = $this->dockEntryResolver->inInboxForSource($inbox, $command->source)->optional()->resolve();

        if ($found->isDefined()) {
            $existing = $found->get();

            return $existing->id;
        }

        $owner = $this->ownerOf($command->source);
        $presentation = DockDefinition::DEFAULT_PRESENTATION;

        return DockEntry::create($inbox, $command->source, $owner, $presentation, $command->assignedBy)->id;
    }

    /**
     * The project of the source, read as the journal itself since the projection admitted it; a source of no project
     * is Global.
     *
     * @throws DockSourceUnavailable
     */
    private function ownerOf(DockIdentity $source): ProjectOwner
    {
        $unavailable = DockSourceUnavailable::of($source->type, $source->id);
        $model = Relation::getMorphedModel($source->type) ?? throw $unavailable;
        $record = $model::query()->withoutGlobalScopes()->find($source->id);

        if ($record === null) {
            throw DockSourceUnavailable::of($source->type, $source->id);
        }

        if ($record instanceof ProjectOwned) {
            return $record->projectOwner();
        }

        return ProjectOwner::global();
    }
}
