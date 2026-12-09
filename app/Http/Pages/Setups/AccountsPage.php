<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Accounts\Data\AccountListData;
use App\Accounts\Data\SignInReceiptData;
use App\Http\Attributes\DataResolver;
use App\Http\Enums\PageData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\LiveEventList;
use App\Http\Pages\Accounts\Resolvers\AccountAddFormDataResolver;
use App\Http\Pages\Accounts\Resolvers\SignInReceiptDataResolver;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Resolvers\AccountItemsDataResolver;
use App\Installation\Contracts\AppContext;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that signs the owner in to Claude Code or Codex, so agents can work: the accounts there are, the add-account
 * wizard, and the way on, which is open with no account too.
 */
#[TypeScript]
final class AccountsPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'setups/Accounts';

    public string $signInLine;

    public string $anotherLabel;

    public string $continueChoice;

    public string $skipLabel;

    /**
     * @var list<ListPageItemData>
     */
    #[DataCollectionOf(ListPageItemData::class), DataResolver(AccountItemsDataResolver::class, invalidatedBy: LiveEventList::PAGE_CHANGES)]
    public LiveProp|array $accountItems;

    #[DataResolver(AccountAddFormDataResolver::class, invalidatedBy: LiveEventList::PAGE_CHANGES)]
    public LiveProp|AccountListData $addForm;

    #[DataResolver(SignInReceiptDataResolver::class, invalidatedBy: [PageData::SignInReceipts])]
    public LiveProp|SignInReceiptData|null $signInReceipt;

    #[Hidden, FromContainer(AccountItemsDataResolver::class)]
    public AccountItemsDataResolver $accountReader;

    public function __construct(
        #[Hidden, FromContainer(AppContext::class)]
        public readonly AppContext $installation,
    ) {
        $this->signInLine = 'Sign in with your account.';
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
            return 'Agents use the accounts you connected.';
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

    private function hasAccounts(): bool
    {
        return $this->accountReader->resolve() !== [];
    }
}
