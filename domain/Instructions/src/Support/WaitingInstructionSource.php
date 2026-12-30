<?php

declare(strict_types=1);

namespace Domain\Instructions\Support;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingQuerySource;
use App\Enums\Icon;
use Domain\Instructions\Enums\InstructionStatus;
use Domain\Instructions\Events\UserInstructionEvent;
use Domain\Instructions\Models\UserInstruction;
use Override;

/**
 * The instructions agents propose. Every user may approve one, as it holds for the agents of all.
 *
 * @extends WaitingQuerySource<UserInstruction>
 */
#[ForRecord(UserInstruction::class)]
#[ReloadSignal(UserInstructionEvent::class)]
final readonly class WaitingInstructionSource extends WaitingQuerySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waiting(): ModelQuery
    {
        return UserInstruction::query()->withStatuses(InstructionStatus::Proposed);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery
    {
        return $waiting;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function askedBy(ModelQuery $waiting, array $actorIds): ModelQuery
    {
        return $waiting->whereIn('text_actor_id', $actorIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function entryOf(RootModel $record): WaitingRecord
    {
        return new WaitingRecord(
            RecordReference::of($record),
            $record->name,
            Icon::Journal,
            route('instructions.show', $record->id),
            $record->created_at,
            new None(),
            $record->text_actor_id,
        );
    }
}
