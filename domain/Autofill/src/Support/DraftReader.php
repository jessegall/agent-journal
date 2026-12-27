<?php

declare(strict_types=1);

namespace Domain\Autofill\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Options\Option;
use App\Http\Data\DialogDraftData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\WayData;
use App\Http\Pages\Contracts\DialogDraftReader;
use Domain\Autofill\Models\Draft;
use Override;

/**
 * Reads the actor's newest draft of a creation dialog for the core list pages.
 */
final readonly class DraftReader implements DialogDraftReader
{
    public function __construct(private CurrentActor $current, private AccountsApi $accounts) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(Actor $actor, string $draftId): Option
    {
        return Draft::query()->ownedBy($actor->actorId())->whereKey($draftId)->option()->map(self::dialogDraftOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('drafts.store');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function canDraft(): bool
    {
        return $this->accounts->exists(AccountFilters::readyFor($this->current->actor()->actorId()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function way(DialogReferenceData $dialog): WayData
    {
        return WayData::draft($dialog, __('autofill.way.label'), __('autofill.way.line'));
    }

    /**
     * The draft as the creation dialog reads it.
     */
    private static function dialogDraftOf(Draft $draft): DialogDraftData
    {
        return $draft->asDialogDraft();
    }
}
