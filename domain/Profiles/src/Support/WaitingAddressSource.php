<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingQuerySource;
use App\Enums\Icon;
use Domain\Profiles\Events\AddressRequestEvent;
use Domain\Profiles\Models\AddressRequest;
use Override;

/**
 * The addresses agents ask to reach, for the user who manages their profile.
 *
 * @extends WaitingQuerySource<AddressRequest>
 */
#[ForRecord(AddressRequest::class)]
#[ReloadSignal(AddressRequestEvent::class)]
final readonly class WaitingAddressSource extends WaitingQuerySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waiting(): ModelQuery
    {
        return AddressRequest::query()->waiting();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery
    {
        return $waiting->decidableBy($viewer->actor, $viewer->actorIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function askedBy(ModelQuery $waiting, array $actorIds): ModelQuery
    {
        return $waiting->forActorIds($actorIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function entryOf(RootModel $record): WaitingRecord
    {
        return new WaitingRecord(
            RecordReference::of($record),
            implode(', ', $record->addressLabels()),
            Icon::Lock,
            route('profiles.show', $record->profile_id),
            $record->created_at,
            new None(),
            new Some($record->actor_id),
        );
    }
}
