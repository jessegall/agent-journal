<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Accounts\Data\StartAccountData;
use App\Accounts\Enums\AccountStatus;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;

/**
 * The account one start ran with, for the owner: its name as it is now, also after it was removed, its state, the
 * driver, and when the start started and ended.
 */
final readonly class AccountStartsShow extends Page
{
    public function __construct(private DriverCatalogue $drivers) {}

    public function of(StartAccountData $use): LayoutTree
    {
        $ended = $use->endedAt === null
            ? LayoutText::build()->key('ended')->text('Still running')->style(TextStyle::Muted)->finish()
            : LayoutText::build()->asTime()->key('ended')->text('Ended')->detail($use->endedAt)->finish();

        return DetailPage::build()->title('Account of a start')->finish()
            ->above(
                LayoutText::build()->asTime()->key('started')->text('Started')->detail($use->startedAt)->finish(),
                $ended,
            )
            ->withFacts(
                LayoutRowData::build()
                    ->key('account')
                    ->label('Account')
                    ->value($use->accountLabel)
                    ->trailing([$this->stateOf($use->accountStatus)])
                    ->finish(),
                LayoutRowData::build()
                    ->key('driver')
                    ->label('Driver')
                    ->value($this->drivers->family($use->driver)->label)
                    ->finish(),
            )
            ->headed();
    }

    /**
     * The account's state in the start page's own words: a start knows no expiry, so it never says Expired.
     */
    private function stateOf(AccountStatus $status): Component
    {
        [$word, $tone] = match ($status) {
            AccountStatus::Authenticated => [
                'Signed in',
                BadgeTone::Good,
            ],
            AccountStatus::Unauthenticated => [
                'Needs sign-in',
                BadgeTone::Warn,
            ],
            AccountStatus::Removing => [
                'Removing',
                BadgeTone::Busy,
            ],
            AccountStatus::Removed => [
                'Removed',
                BadgeTone::Quiet,
            ],
        };

        return LayoutText::build()->asBadge()->key('state')->text($word)->tone($tone)->finish();
    }
}
