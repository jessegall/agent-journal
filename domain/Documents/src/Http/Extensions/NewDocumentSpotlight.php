<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Extensions;

use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Enums\SpotlightType;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Override;

/**
 * New document in the Spotlight.
 */
final readonly class NewDocumentSpotlight implements SpotlightSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        $action = PageActionData::post(
            __('documents.actions.label'),
            ReaderActionAddress::withoutRecord(DraftDocumentCommand::class, ReaderActionAddress::QUIET),
        )->withIcon(Icon::Add);

        return [SpotlightItemData::of(SpotlightType::Action, MenuItemData::fromPageActionData($action))];
    }
}
