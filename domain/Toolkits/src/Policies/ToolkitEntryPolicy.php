<?php

declare(strict_types=1);

namespace Domain\Toolkits\Policies;

use App\Authorization\OwnedRecordPolicy;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Auth\Access\Response;
use Override;

/**
 * A toolkit belongs to the actor that made it. The model itself refuses every change of one the journal ships.
 */
final readonly class ToolkitEntryPolicy extends OwnedRecordPolicy
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function update(Actor $actor, RootModel $record): Response
    {
        if ($record instanceof ToolkitEntry && $record->origin->is(EntryOrigin::Shipped)) {
            return Response::allow();
        }

        return parent::update($actor, $record);
    }
}
