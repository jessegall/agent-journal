<?php

declare(strict_types=1);

namespace Domain\Screenshots\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Screenshots\Commands\InstallBrowser\InstallBrowserCommand;
use Domain\Screenshots\Enums\BrowserState;
use Domain\Screenshots\Models\BrowserInstall;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of the browser a chat asked for, with the button that installs it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class BrowserInstallCardData extends RecordCardData
{
    public static function fromBrowserInstall(BrowserInstall $install): self
    {
        [$status, $tone] = match ($install->state) {
            BrowserState::Asked => [RecordCardStatus::Waiting, StateTone::Waiting],
            BrowserState::Installing => [RecordCardStatus::Open, StateTone::Busy],
            BrowserState::Installed => [RecordCardStatus::Ended, StateTone::Good],
            BrowserState::Failed => [RecordCardStatus::Waiting, StateTone::Danger],
        };

        $action = Option::when($install->isInstallable(), static fn (): PageActionData => PageActionData::ofCommand(
            __('screenshots.card.install'),
            InstallBrowserCommand::class,
            $install->id,
        ));

        $card = new self(
            __('screenshots.card.label'),
            __('screenshots.card.title'),
            Icon::Monitor,
            ReaderStateData::of(__("screenshots.card.state.{$install->state->value}"), $tone),
            $status,
            route('chats.show', $install->inbox_id),
            action: $action,
        );

        return $card->withValue(RecordCardValueData::text(__('screenshots.card.size')));
    }
}
