<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Requests\Profiles\AccountsInput;
use App\Http\Pages\Accounts\Partials\AddAccountPart;

use App\Http\Pages\Page;

use App\Accounts\Data\AccountListPageData;
use App\Accounts\Data\AccountRowData;
use App\Accounts\Data\AccountUsageData;
use App\Accounts\Data\AccountUsageWindowData;
use App\Accounts\Data\SelectedAccount;
use App\Accounts\Enums\AccountStatus;
use App\Accounts\Enums\UsageWindowSlot;
use App\Accounts\NoAccountsYet;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Settings\Enums\ActionMethod;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Detail\LayoutBackData;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Progress\LayoutProgressData;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\List\ListPage;
use App\Http\Components\List\ListPaging;
use App\Http\Components\Settings\SettingsGroup;
use App\Http\Components\Settings\SettingsRow;
use App\Http\Components\Settings\SettingsRowFields;
use App\Http\Components\Slot\LayoutSlot;
use App\Http\Components\Slot\SlotReference;
use Carbon\CarbonImmutable;

/**
 * The accounts as the design draws them: each by its driver mark, name, type and sign-in state, and the reader of the
 * chosen one with Name, the defaults for new starts, Sign-in and its usage readings. Add account opens the native
 * sign-in flow in the reader, since its steps are not declared.
 */
final readonly class AccountsIndex extends Page
{
    public const string WEEK_LABEL = 'This week';

    public const string SESSION_LABEL = 'This session, the last 5 hours';

    private const int WEEK_MINUTES = 10080;

    private const int SESSION_MINUTES = 300;

    public function __construct(private DriverCatalogue $drivers) {}

    public function of(AccountListPageData $accounts, AccountsInput $input, SlotReference|null $selection): LayoutTree
    {
        $reader = $accounts->addForm !== null
            ? [LayoutPartData::build()
                ->asNative()
                ->key('sign-in')
                ->native(
                    AddAccountPart::from(['key' => 'add-account-part', 'props' => $accounts->addForm]),
                )
                ->finish()]
            : ($selection === null ? [] : [LayoutSlot::from(['reference' => $selection])]);

        $adding = LayoutActionData::build()->query(['add' => '1', 'account' => ''])->finish();

        $list = ListPage::build()
            ->title('Accounts')
            ->rows($accounts->rows, fn (AccountRowData $row) => $this->rowOf($row, $input->account ?? ''))
            ->empty(NoAccountsYet::addingWith($adding))
            ->counting($accounts->total)
            ->paged(ListPaging::build()->page($accounts->page)->lastPage($accounts->lastPage)->finish())
            ->creating('Add account', $adding)
            ->withReader(LayoutBackData::build()
                ->href(route('accounts.accounts', [], false))
                ->label('Accounts')
                ->finish(), ...$reader);

        if ($input->back === 'new-chat') {
            $back = LayoutActionData::build()->href(route('home', ['newChat' => '1'], false))->finish();
            $list = $list->creatingWith(
                LayoutPartData::build()->asAction()->key('back-to-chat')->label('Back to New chat')->action($back)->finish(),
                LayoutPartData::build()->asCreation()->key('add')->label('Add account')->action($adding)->finish(),
            );
        }

        return $list->finish();
    }

    private function rowOf(AccountRowData $row, string $chosen): LayoutRowData
    {
        return LayoutRowData::build()
            ->key($row->id)
            ->label($row->label)
            ->detail($this->detailOf($row))
            ->query(['account' => $row->id, 'add' => '', 'usage_page' => ''])
            ->isCurrent($row->id === $chosen)
            ->hasColumns(true)
            ->leading(
                [LayoutPartData::build()
                    ->asText()
                    ->key('driver')
                    ->value($row->driver)
                    ->style('driver')
                    ->finish()],
            )
            ->trailing(
                [
                    ...$this->usageMeterOf($row),
                    LayoutPartData::build()
                        ->asBadge()
                        ->key('state')
                        ->text($this->stateWordOf($row))
                        ->tone($this->stateToneOf($row))
                        ->finish(),
                ],
            )
            ->finish();
    }

    /**
     * The row's second line as the design words it: what kind of account it is, such as Claude Code subscription,
     * then default for new starts when new starts run on it.
     */
    private function detailOf(AccountRowData $row): string
    {
        $type = $this->typeOf($row);

        if ($row->isStartDefault) {
            return "{$type} · default for new starts";
        }

        return $type;
    }

    private function typeOf(AccountRowData $row): string
    {
        $driver = $this->drivers->family($row->driver);

        return $row->signIn->accountTypeFor($driver->label);
    }

    /**
     * The line under the reader's title as the design draws it: the kind of account and, when its sign-in ends on a
     * known day, that day.
     */
    private function summaryOf(AccountRowData $row): string
    {
        $type = $this->typeOf($row);

        if ($row->expiresAt === null) {
            return $type;
        }

        return "{$type} · Expires {$this->dayOf($row->expiresAt)}";
    }

    private function dayOf(string $moment): string
    {
        return CarbonImmutable::parse($moment)->format('j M Y');
    }

    /**
     * The row's usage as the design draws it beside the state: the meter alone, at the most used of the windows a
     * driver measured, with every window's reading as its tip; none when nothing was measured.
     *
     * @return list<LayoutPartData>
     */
    private function usageMeterOf(AccountRowData $row): array
    {
        if (! $row->usage instanceof AccountUsageData) {
            return [];
        }

        $measuredWindows = array_values(array_filter(
            $row->usage->windows,
            fn (AccountUsageWindowData $window) => $window->usedPercent !== null,
        ));

        if ($measuredWindows === []) {
            return [];
        }

        $readings = implode(' · ', array_map(
            fn (AccountUsageWindowData $window) => "{$this->windowLabel($window)} {$this->usedText($window)}",
            $measuredWindows,
        ));

        return [
            LayoutPartData::build()
                ->asUsage()
                ->key('usage')
                ->progress(
                    LayoutProgressData::build()
                        ->value(
                            max(array_map(fn (AccountUsageWindowData $window) => (float) $window->usedPercent, $measuredWindows)),
                        )
                        ->max(100)
                        ->label('Usage')
                        ->unit('percent')
                        ->finish(),
                )
                ->tip($readings)
                ->finish(),
        ];
    }

    public function readerOf(SelectedAccount $account): LayoutPartData
    {
        $row = $account->row;

        $groups = [$this->identityGroup($row)];

        if ($row->usage instanceof AccountUsageData) {
            $groups[] = $this->usageGroup($row->usage);
        }

        $paging = ListPaging::build()
            ->page($account->usagePage)
            ->lastPage($account->usageLastPage)
            ->parameter('usage_page')
            ->finish();

        return DetailPage::build()->title($row->label)->finish()
            ->summarising($this->summaryOf($row))
            ->withStanding(...[...array_map(fn (SettingsGroup $group) => $group->part(), $groups), ...$paging->parts()])
            ->part();
    }

    /**
     * The account as the design draws it: its Name, for a signed-in account whether new starts run on it and their
     * model and effort there, and the Sign-in row with its state or the button that signs in again.
     */
    private function identityGroup(AccountRowData $row): SettingsGroup
    {
        $rows = [$this->nameRow($row)];

        if ($row->status === AccountStatus::Authenticated) {
            $rows = [
                ...$rows,
                ...$this->startDefaultRows($row),
            ];
        }

        $rows[] = SettingsRow::build()
            ->key('sign-in')
            ->label('Sign-in')
            ->control(
                $row->status === AccountStatus::Unauthenticated
                ? $this->form('sign-in-again', 'accounts.sign-in-again', $row->id, 'Sign in again')
                : LayoutPartData::build()
                    ->asBadge()
                    ->key('state')
                    ->text($this->stateWordOf($row))
                    ->tone($this->stateToneOf($row))
                    ->finish(),
            )
            ->help($this->signInHelp($row))
            ->finish();

        return SettingsGroup::build()->key('account')->title('Account')->finish()->leading()->withRows(...$rows);
    }

    private function nameRow(AccountRowData $row): SettingsRow
    {
        $rename = LayoutFormData::build()
            ->method(ActionMethod::Patch)
            ->href(route('accounts.rename', ['account' => $row->id], false))
            ->fixed(['seenRevision' => $row->nameRevision])
            ->isKeyed(true)
            ->finish();

        return SettingsRow::build()
            ->key('name')
            ->label('Name')
            ->control(
                LayoutPartData::build()
                    ->asForm()
                    ->key('rename')
                    ->form($rename)
                    ->style('live')
                    ->children(
                        LayoutPartData::build()
                            ->asField()
                            ->key('label')
                            ->label('Name')
                            ->field(LayoutFieldData::build()->name('label')->value($row->label)->finish())
                            ->style('text')
                            ->finish(),
                    )
                    ->finish(),
            )
            ->help('Shown in the account list and the agent bar.')
            ->finish();
    }

    /**
     * Default for new starts, and the model and effort new starts run on the account; each row sends its own field with
     * the other two as they stand, as the route takes all three.
     *
     * @return list<SettingsRow>
     */
    private function startDefaultRows(AccountRowData $row): array
    {
        $family = $this->drivers->family($row->driver);

        $standing = [
            'isDefault' => $row->isStartDefault ? '1' : '0',
            'model' => $row->startModel ?? '',
            'effort' => $row->startEffort ?? '',
        ];

        return [
            $this->startDefaultRow(
                $row,
                $standing,
                'Default for new starts',
                LayoutFieldData::build()->name('isDefault')->value($standing['isDefault'])->finish(),
                'toggle',
            )->help($row->isStartDefault ? 'New starts run on this account.' : 'New starts run on another account.')
                ->finish(),
            $this->startDefaultRow(
                $row,
                $standing,
                'Model for new starts',
                $this->startChoice('model', $standing['model'], $family->models),
                'choice',
            )->help("The model new starts run on this account; the driver's own when none is chosen.")
                ->finish(),
            $this->startDefaultRow(
                $row,
                $standing,
                'Effort for new starts',
                $this->startChoice('effort', $standing['effort'], $family->effortChoices()),
                'choice',
            )->help("The effort new starts run on this account; the driver's own when none is chosen.")
                ->finish(),
        ];
    }

    /**
     * One live row of the defaults: a form to the start-defaults route sending its field, with the other values fixed.
     *
     * @param  array<string, string>  $standing
     */
    private function startDefaultRow(
        AccountRowData $row,
        array $standing,
        string $label,
        LayoutFieldData $field,
        string $style,
    ): SettingsRowFields {
        $form = LayoutFormData::build()
            ->method(ActionMethod::Post)
            ->href(route('accounts.start-defaults', ['account' => $row->id], false))
            ->fixed(array_diff_key($standing, [$field->name => true]))
            ->isKeyed(true)
            ->finish();

        return SettingsRow::build()
            ->key("start-{$field->name}")
            ->label($label)
            ->control(
                LayoutPartData::build()
                    ->asForm()
                    ->key("start-defaults-{$field->name}")
                    ->form($form)
                    ->style('live')
                    ->children(
                        LayoutPartData::build()->asField()->key($field->name)->label($label)->field($field)->style($style)->finish(),
                    )
                    ->finish(),
            );
    }

    /**
     * @param  list<string>  $choices
     */
    private function startChoice(string $name, string $value, array $choices): LayoutFieldData
    {
        return LayoutFieldData::build()
            ->name($name)
            ->value($value)
            ->options(['', ...$choices])
            ->optionLabels(["The driver's own", ...$choices])
            ->finish();
    }

    private function signInHelp(AccountRowData $row): string
    {
        return match (true) {
            $row->status === AccountStatus::Authenticated && $row->expiresAt !== null => "Signed in. It expires on {$this->dayOf($row->expiresAt)}.",
            $row->status === AccountStatus::Authenticated => 'Signed in.',
            $this->hasExpired($row) => 'Expired. Sign in again so agents can use it.',
            default => 'Not signed in yet. Sign in so agents can use it.',
        };
    }

    private function hasExpired(AccountRowData $row): bool
    {
        return $row->expiresAt !== null && CarbonImmutable::parse($row->expiresAt)->isPast();
    }

    /**
     * The usage readings as the design draws them: each window with its reset time and a meter below its label; a
     * window no driver measured says Usage unavailable.
     */
    private function usageGroup(AccountUsageData $usage): SettingsGroup
    {
        $rows = array_map(fn (AccountUsageWindowData $window) => $this->windowRow($window), $usage->windows);

        return SettingsGroup::build()->key('usage')->title('Usage')->finish()->withRows(...$rows);
    }

    private function windowRow(AccountUsageWindowData $window): SettingsRow
    {
        $key = $window->limitId.$window->slot->value;
        $label = $this->windowLabel($window);
        $reset = $window->resetsAt === null ? null : "Resets {$this->resetTime($window->resetsAt)}.";

        if ($window->usedPercent === null) {
            return SettingsRow::build()
                ->key($key)
                ->label($label)
                ->value('Usage unavailable')
                ->help($reset)
                ->finish()->inBlock();
        }

        return SettingsRow::build()
            ->key($key)
            ->label($label)
            ->control(
                LayoutPartData::build()
                    ->asUsage()
                    ->key('meter')
                    ->progress(
                        LayoutProgressData::build()
                            ->value($window->usedPercent)
                            ->max(100)
                            ->label("{$label} used")
                            ->unit('percent')
                            ->finish(),
                    )
                    ->finish(),
            )
            ->help($reset)
            ->isBlock(true)
            ->finish();
    }

    /**
     * The window as the design names it: this week for the seven-day window and this session, the last 5 hours, for
     * the five-hour one, by the length a driver reported when its slot does not say.
     */
    private function windowLabel(AccountUsageWindowData $window): string
    {
        $isWeek = $window->slot === UsageWindowSlot::SevenDay || $window->windowMinutes === self::WEEK_MINUTES;
        $isSession = $window->slot === UsageWindowSlot::FiveHour || $window->windowMinutes === self::SESSION_MINUTES;

        return match (true) {
            $isWeek => self::WEEK_LABEL,
            $isSession => self::SESSION_LABEL,
            default => ucfirst(str_replace('_', ' ', $window->slot->value)),
        };
    }

    /**
     * When a window resets, counted from now in the largest whole unit: minutes under an hour, hours under two days,
     * days after that.
     */
    private function resetTime(string $resetsAt): string
    {
        $minutes = max(1, (int) ceil(CarbonImmutable::now()->diffInMinutes(CarbonImmutable::parse($resetsAt))));

        return match (true) {
            $minutes < 60 => "in {$minutes} min",
            $minutes < 2880 => 'in '.intdiv($minutes, 60).' h',
            default => 'in '.intdiv($minutes, 1440).' days',
        };
    }

    private function usedText(AccountUsageWindowData $window): string
    {
        return ((int) round((float) $window->usedPercent)).'% used';
    }

    private function form(string $key, string $route, string $account, string $label): LayoutPartData
    {
        return LayoutPartData::build()
            ->asForm()
            ->key($key)
            ->form(
                LayoutFormData::build()
                    ->method(ActionMethod::Post)
                    ->href(route($route, ['account' => $account], false))
                    ->isKeyed(true)
                    ->finish(),
            )
            ->style('inline')
            ->children(
                LayoutPartData::build()
                    ->asAction()
                    ->key("{$key}-send")
                    ->label($label)
                    ->action(LayoutActionData::build()->submits(true)->finish())
                    ->finish(),
            )
            ->finish();
    }

    /**
     * Not signed in and expired are states that have not started, drawn with a hollow dot; the rest are quiet.
     */
    private function stateToneOf(AccountRowData $row): string
    {
        if ($row->status === AccountStatus::Unauthenticated) {
            return 'waiting';
        }

        return 'quiet';
    }

    private function stateWordOf(AccountRowData $row): string
    {
        return match (true) {
            $row->status === AccountStatus::Authenticated => 'Signed in',
            $row->status === AccountStatus::Unauthenticated && $this->hasExpired($row) => 'Expired',
            $row->status === AccountStatus::Unauthenticated => 'Not signed in',
            $row->status === AccountStatus::Removing => 'Removing',
            default => 'Removed',
        };
    }
}
