<?php

declare(strict_types=1);

namespace Domain\Screenshots\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingQuerySource;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Screenshots\Events\BrowserInstallEvent;
use Domain\Screenshots\Models\BrowserInstall;
use Override;

/**
 * The browsers agents ask for, for the user they work for.
 *
 * @extends WaitingQuerySource<BrowserInstall>
 */
#[ForRecord(BrowserInstall::class)]
#[ReloadSignal(BrowserInstallEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class WaitingBrowserSource extends WaitingQuerySource
{
    public function __construct(private UserChats $chats) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waiting(): ModelQuery
    {
        return BrowserInstall::query()->installable();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery
    {
        return $waiting->forActorIds($viewer->actorIds);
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
        $shownId = $this->chats->shownFor($record->actor_id, new Some($record->inbox_id));

        return new WaitingRecord(
            RecordReference::of($record),
            __('screenshots.card.title'),
            Icon::Monitor,
            route('chats.show', $shownId->getOrElse($record->inbox_id)),
            $record->created_at,
            askerActorId: new Some($record->actor_id),
        );
    }
}
