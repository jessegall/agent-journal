<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Pages;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageLinkData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Agents\Http\Layouts\AgentsPageLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The accounts agents run on, the Accounts view of the agents section, with the actions that add a Claude or a Codex
 * account from a pasted login.
 *
 * @extends ListPageLayout<Account>
 */
#[TypeScript]
final class AccountsIndexPage extends ListPageLayout
{
    /**
     * The name of each provider's add dialog.
     */
    private const array DIALOGS = [
        'claude' => 'accounts.create.claude',
        'codex' => 'accounts.create.codex',
    ];

    /**
     * The hint under each provider's secret field.
     */
    private const array SECRET_PLACEHOLDERS = [
        'claude' => 'Paste the token claude setup-token prints',
        'codex' => 'Paste an OpenAI API key',
    ];

    /**
     * The page's Inertia component.
     */
    public function component(): string
    {
        return 'agents/Accounts';
    }

    /**
     * The title of the accounts list.
     */
    protected function title(): string
    {
        return 'Accounts';
    }

    protected function query(): Builder
    {
        return Account::query()->newestFirst();
    }

    /**
     * Draws an account as a list item with its name and provider.
     *
     * @param  Account  $record
     */
    protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('agents.accounts');
        $provider = $record->provider->label();

        return new ListPageItemData($record->id, $record->label, $provider, $href, Icon::Accounts);
    }

    /**
     * The notice shown when there are no accounts.
     */
    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Accounts, 'No accounts yet', 'An account is the Claude or Codex login agents run on.');
    }

    /**
     * Adding a Claude account, with adding a Codex account beside it.
     */
    protected function actions(): PageActionSetData
    {
        $claude = PageActionData::dialog('Add Claude account', self::DIALOGS['claude']);
        $codex = PageActionData::dialog('Add Codex account', self::DIALOGS['codex']);

        return PageActionSetData::withOptions($claude, [$codex]);
    }

    /**
     * The dialogs that add an account of each provider from its name and pasted login.
     *
     * @return list<CreationFormData>
     */
    protected function creationForms(): array
    {
        return array_map(self::formOf(...), AccountProvider::cases());
    }

    protected function listHref(): string
    {
        return route('agents.accounts');
    }

    /**
     * The agents section's views, with the accounts chosen.
     *
     * @return list<PageLinkData>
     */
    protected function views(): array
    {
        return AgentsPageLayout::sectionViews($this->layoutRequest);
    }

    /**
     * The dialog that adds an account of the provider.
     */
    private static function formOf(AccountProvider $provider): CreationFormData
    {
        $label = $provider->label();
        $fields = [
            CreationFieldData::text('label', 'Name', 'A name such as Work'),
            CreationFieldData::text('secret', 'Login', self::SECRET_PLACEHOLDERS[$provider->value]),
        ];
        $url = route('setup.accounts.store', ['provider' => $provider->value]);

        return CreationFormData::of(self::DIALOGS[$provider->value], "Add {$label} account", $fields, 'Add account', $url);
    }
}
