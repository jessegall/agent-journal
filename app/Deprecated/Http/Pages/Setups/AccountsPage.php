<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups;

use App\Deprecated\Accounts\Data\AccountSummaryData;
use App\Deprecated\Accounts\Data\DriverMethodsData;
use App\Deprecated\Accounts\Data\SignInAttemptData;
use App\Deprecated\Accounts\Data\SignInReceiptData;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\Setups\SetupStepPageLayout;
use App\Deprecated\Http\Pages\Accounts\Resolvers\SignInReceiptDataResolver;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use App\Deprecated\Http\Pages\Setups\Data\SetupDriverChoiceData;
use App\Deprecated\Http\Pages\Setups\Resolvers\AccountItemsDataResolver;
use App\Deprecated\Http\Pages\Setups\Resolvers\AddAttemptsDataResolver;
use App\Deprecated\Http\Pages\Setups\Resolvers\AddMethodsDataResolver;
use App\Deprecated\Http\Pages\Setups\Resolvers\AddRecordsDataResolver;
use App\Deprecated\Http\Pages\Setups\Resolvers\DriverChoicesDataResolver;
use App\Deprecated\Http\Pages\Setups\Resolvers\ProjectNotesDataResolver;
use App\Deprecated\Http\Requests\Accounts\SignInReceiptRequest;
use App\Deprecated\Installation\Contracts\AppContext;
use Illuminate\Support\Str;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\Optional as TypeScriptOptional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that signs the owner in to Claude Code or Codex, so agents can work: the accounts there are, the add-account
 * wizard, and the way on, which is open with no account too.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountsPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'setups/Accounts';

    public string $anotherLabel;

    public string $continueChoice;

    public string $skipLabel;

    /**
     * @var list<SetupDriverChoiceData>
     */
    #[DataCollectionOf(SetupDriverChoiceData::class), DataResolver(DriverChoicesDataResolver::class)]
    public ClosureLazy|array $driverChoices;

    /**
     * @var list<string>
     */
    #[DataResolver(ProjectNotesDataResolver::class)]
    public ClosureLazy|array $projectNotes;

    /**
     * @var list<ListPageItemData>
     */
    #[DataCollectionOf(ListPageItemData::class), DataResolver(AccountItemsDataResolver::class, invalidatedBy: [PageData::Accounts])]
    public LiveProp|array $accountItems;

    /**
     * @var list<DriverMethodsData>
     */
    #[TypeScriptOptional, DataCollectionOf(DriverMethodsData::class), DataResolver(AddMethodsDataResolver::class)]
    public OptionalProp|array $addMethods;

    /**
     * @var list<SignInAttemptData>
     */
    #[
        TypeScriptOptional,
        DataCollectionOf(SignInAttemptData::class),
        DataResolver(AddAttemptsDataResolver::class, invalidatedBy: [PageData::Accounts]),
    ]
    public OptionalProp|array $addAttempts;

    /**
     * @var list<AccountSummaryData>
     */
    #[
        TypeScriptOptional,
        DataCollectionOf(AccountSummaryData::class),
        DataResolver(AddRecordsDataResolver::class, invalidatedBy: [PageData::Accounts]),
    ]
    public OptionalProp|array $addRecords;

    #[DataResolver(
        SignInReceiptDataResolver::class,
        invalidatedBy: [PageData::SignInReceipts],
        subjectRequest: SignInReceiptRequest::class,
    )]
    public LiveProp|SignInReceiptData|null $signInReceipt;

    #[Hidden, FromContainer(AccountItemsDataResolver::class)]
    public AccountItemsDataResolver $accountReader;

    #[Hidden, FromContainer(AddRecordsDataResolver::class)]
    public AddRecordsDataResolver $recordsReader;

    #[Hidden, FromContainer(DriverService::class)]
    public DriverService $drivers;

    public function __construct(
        #[Hidden, FromContainer(AppContext::class)]
        public readonly AppContext $installation,
    ) {
        $this->anotherLabel = 'Connect another account';
        $this->continueChoice = 'continue';
        $this->skipLabel = 'Skip for now';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        if ($this->hasAccounts()) {
            return 'Account connected';
        }

        return 'Connect an account';
    }

    protected function line(): string
    {
        if ($this->hasAccounts()) {
            return $this->connectedLine();
        }

        if ($this->installation->isHosted()) {
            return 'Optional. Lets agents run on the server while your machine is off.';
        }

        return 'Optional. Lets agents run on an account of their own.';
    }

    /**
     * Back leads to the step before only while no account is connected; after that the way is on.
     */
    protected function back(): SetupActionData|Optional
    {
        if ($this->hasAccounts()) {
            return Optional::create();
        }

        return new SetupActionData('Back', 'back');
    }

    protected function primary(): SetupActionData|Optional
    {
        if ($this->hasAccounts()) {
            return new SetupActionData('Continue', $this->continueChoice);
        }

        return Optional::create();
    }

    /**
     * Whose accounts the agents now use, by driver: one account reads account, more read accounts.
     */
    private function connectedLine(): string
    {
        $accounts = $this->recordsReader->resolve();
        $driverLabels = array_map($this->driverLabelOf(...), $accounts);
        $drivers = array_unique($driverLabels);
        $noun = Str::plural('account', count($accounts));
        $where = $this->installation->isHosted() ? 'Agents on the server' : 'Agents';

        return "{$where} use your ".implode(' and ', $drivers)." {$noun}.";
    }

    private function driverLabelOf(AccountSummaryData $account): string
    {
        return $this->drivers->get($account->record->driver)->label();
    }

    private function hasAccounts(): bool
    {
        return $this->accountReader->resolve() !== [];
    }
}
