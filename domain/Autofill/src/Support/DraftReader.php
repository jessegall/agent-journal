<?php

declare(strict_types=1);

namespace Domain\Autofill\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogDraftData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\DraftingOffData;
use App\Http\Data\PageLinkData;
use App\Http\Data\WayData;
use App\Http\Pages\Contracts\DialogDraftReader;
use Domain\Autofill\Models\Draft;
use Override;

/**
 * Reads the actor's newest draft of a creation dialog for the core list pages.
 */
final readonly class DraftReader implements DialogDraftReader
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(Actor $actor, string $id): Option
    {
        return Draft::query()->ownedBy($actor->actorId())->whereKey($id)->option()->map(self::dialogDraftOf(...));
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
    public function offReason(): Option
    {
        if (Account::query()->held()->exists()) {
            return None::create();
        }

        $linkLabel = __('autofill.drafting_off.link_label');
        $link = PageLinkData::of($linkLabel, route('accounts.index'), false);

        $reason = DraftingOffData::from([
            'text' => __('autofill.drafting_off.text'),
            'link' => $link,
        ]);

        return new Some($reason);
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
