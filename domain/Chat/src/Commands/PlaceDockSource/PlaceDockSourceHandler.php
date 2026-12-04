<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PlaceDockSource;

use App\Inboxes\Models\Inbox;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Models\DockPlacement;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Database\Eloquent\Relations\Relation;

final readonly class PlaceDockSourceHandler extends ChatCommandHandler
{
    /**
     * Docks the source in the locked chat, or answers the placement it has there already, kept as it was.
     */
    public function handle(PlaceDockSourceCommand $command): string
    {
        $inbox = Inbox::findLockedById($command->chatId);
        $existing = DockPlacement::findDocked($inbox, $command->source);

        if ($existing !== null) {
            return $existing->id;
        }

        $owner = $this->ownerOf($command->source);
        $presentation = DockDefinition::DEFAULT_PRESENTATION;

        return DockPlacement::create($inbox, $command->source, $owner, $presentation, $command->assignedBy)->id;
    }

    /**
     * The project of the source, read as the journal itself since the projection admitted it; a source of no project
     * is Global.
     *
     * @throws DockSourceUnavailable
     */
    private function ownerOf(DockIdentity $source): ProjectOwner
    {
        $model = Relation::getMorphedModel($source->type) ?? throw DockSourceUnavailable::of($source->type, $source->id);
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
