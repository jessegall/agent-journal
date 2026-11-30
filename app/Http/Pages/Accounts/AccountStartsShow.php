<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Pages\Page;

use App\Accounts\Data\StartAccountData;
use App\Accounts\Enums\AccountStatus;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Collection\LayoutRowData;

/**
 * The account one start ran with, for the owner: its name as it is now, also after it was removed, its state, the
 * driver, and when the start started and ended.
 */
final readonly class AccountStartsShow extends Page
{
    public function __construct(private DriverCatalogue $drivers) {}

    public function of(StartAccountData $use): DeclaredLayoutData
    {
        $ended = $use->endedAt === null
            ? LayoutPartData::build()->asText()->key('ended')->value('Still running')->style('muted')->finish()
            : LayoutPartData::build()->asTime()->key('ended')->label('Ended')->detail($use->endedAt)->finish();

        return DetailPage::build()->title('Account of a start')->finish()
            ->above(
                LayoutPartData::build()->asTime()->key('started')->label('Started')->detail($use->startedAt)->finish(),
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
    private function stateOf(AccountStatus $status): LayoutPartData
    {
        [$word, $tone] = match ($status) {
            AccountStatus::Authenticated => [
                'Signed in',
                'good',
            ],
            AccountStatus::Unauthenticated => [
                'Needs sign-in',
                'warn',
            ],
            AccountStatus::Removing => [
                'Removing',
                'busy',
            ],
            AccountStatus::Removed => [
                'Removed',
                'quiet',
            ],
        };

        return LayoutPartData::build()->asBadge()->key('state')->text($word)->tone($tone)->finish();
    }
}
