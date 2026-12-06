<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockProjectedSource;

use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\InboxScope;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Database\Eloquent\Relations\Relation;

// ----------[ Resolver Scopes ]----------

#[Scoped(Chat::class, new InboxScope('chatId'))]

final readonly class DockProjectedSourceHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private ChatResolver $chat,

    ) {}

    /**
     * Docks the source in the locked chat, or answers the entry it has there already, kept as it was.
     */
    public function handle(DockProjectedSourceCommand $command): string
    {
        $chat = $this->chat->resolve();
        $docked = $chat->dockEntryOf($command->source);

        if ($docked->isDefined()) {
            return $docked->get()->id;
        }

        $owner = $this->ownerOf($command->source);
        $presentation = DockDefinition::DEFAULT_PRESENTATION;

        return DockEntry::create($chat, $command->source, $owner, $presentation, $command->assignedBy)->id;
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
