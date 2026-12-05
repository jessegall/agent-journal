<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Accounts\Data\AccountListData;
use App\Http\Pages\Accounts\Resolvers\AccountAddFormResolver;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Pages\Setups\Resolvers\AccountItemsResolver;
use App\Http\Pages\Setups\Resolvers\SetupCursorResolver;
use App\Installation\Contracts\AppContext;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that signs the owner in to Claude Code or Codex, so agents can work: the accounts there are, the add-account
 * wizard, and the way on, which is open with no account too.
 */
#[TypeScript]
final class AccountsPage extends PageObject
{
    public const string COMPONENT = 'setups/Accounts';

    public string $title;

    public string $line;

    public string $addLabel;

    public string $continueChoice;

    public string $continueLabel;

    public string $skipLabel;

    public string $backChoice;

    public string $backLabel;

    /**
     * @var list<ListPageItemData>
     */
    #[Resolver(AccountItemsResolver::class)]
    #[DataCollectionOf(ListPageItemData::class)]
    public array $accountItems;

    #[Resolver(AccountAddFormResolver::class)]
    public AccountListData $addForm;

    public function __construct(
        #[Resolver(SetupCursorResolver::class)]
        public readonly SetupCursorData $cursor,
        #[Hidden, FromContainer(AppContext::class)]
        public readonly AppContext $installation,
    ) {
        $this->title = 'Connect an account';

        $this->line = $this->installation->isHosted()
            ? 'Agents on this server run on an account of yours. Sign one in here; you can add more in Settings › Accounts.'
            : 'Agents run on your Claude Code or Codex account. Sign one in now, or skip and add one later in Settings › Accounts.';

        $this->addLabel = 'Add an account';
        $this->continueChoice = 'continue';
        $this->continueLabel = 'Continue';
        $this->skipLabel = 'Skip for now';
        $this->backChoice = 'back';
        $this->backLabel = 'Back';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title;
    }

    protected function liveProps(): array
    {
        return [
            'cursor',
            'accountItems',
            'addForm',
        ];
    }
}
