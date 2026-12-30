<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Sources;

use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Enums\VersionStatus;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Dialogs\Users\AddUserDialog;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Enums\SpotlightType;
use App\Http\Support\OwnerCheck;
use Carbon\CarbonImmutable;
use Override;

/**
 * What only an owner of the journal does: inviting a user, and updating the journal while a newer version waits.
 */
final readonly class OwnerSpotlight implements SpotlightSource
{
    public function __construct(
        private OwnerCheck $owner,
        private UpdateFolder $updates,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        if (! $this->owner->passes()) {
            return [];
        }

        $dialog = DialogReferenceData::to(AddUserDialog::class);
        $invite = PageActionData::dialog(__('core.spotlight.invite_user'), $dialog)->withIcon(Icon::Invite);

        return [
            SpotlightItemData::of(SpotlightType::Action, MenuItemData::fromPageActionData($invite)),
            ...$this->updateLines(),
        ];
    }

    /**
     * Update journal while a newer version waits to be installed.
     *
     * @return list<SpotlightItemData>
     */
    private function updateLines(): array
    {
        $status = $this->updates->status();

        if (! $status->hasNewest() || $status->state(CarbonImmutable::now())->isNot(VersionStatus::NewerReady)) {
            return [];
        }

        $update = PageActionData::post(__('core.spotlight.update'), route('settings.updates.request', absolute: false))
            ->withIcon(Icon::Restart);

        return [SpotlightItemData::of(SpotlightType::Action, MenuItemData::fromPageActionData($update))];
    }
}
