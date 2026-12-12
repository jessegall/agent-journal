<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Events\AccountLoginEvent;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Http\Attributes\DataResolver;
use App\Http\Enums\Icon;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use Inertia\LiveProp;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's accounts step: sign in to Claude Code or Codex so agents can run on the server, wait while the sign-in
 * runs in a new tab, and see the accounts connected.
 */
#[TypeScript]
final class AccountsSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    public string $skipLabel = 'Skip for now';

    public string $openSignInLabel = 'Open the sign-in page';

    public string $deviceCodeLine = 'Enter this code on the sign-in page:';

    public string $codeHint = 'Paste the code the sign-in page shows.';

    public string $cancelLabel = 'Cancel';

    public string $codeLabel = 'Code';

    public string $sendCodeLabel = 'Continue';

    public string $connectedState = 'signed in';

    public string $anotherLabel = 'Connect another account';

    public string $continueLabel = 'Continue';

    /**
     * The actor's sign-in that still runs, at most one; none while no sign-in runs. Reloaded as a sign-in changes.
     *
     * @var LiveProp|list<AccountLoginResource>
     */
    #[Computed]
    public LiveProp|array $runningLogins {
        get => DataResolver::liveReadOf($this->readRunningLogins(...), [AccountLoginEvent::class]);
    }

    /**
     * The step while a sign-in runs, titled for its provider; none while no sign-in runs. Reloaded as a sign-in
     * changes.
     *
     * @var LiveProp|list<SetupStepLayoutData>
     */
    #[Computed]
    public LiveProp|array $signingLayouts {
        get => DataResolver::liveReadOf($this->readSigningLayouts(...), [AccountLoginEvent::class]);
    }

    /**
     * The step once an account is connected.
     */
    #[Computed]
    public ClosureLazy|SetupStepLayoutData $connectedLayout {
        get => Lazy::closure($this->buildConnectedLayout(...));
    }

    /**
     * Every account the journal holds, reloaded as a sign-in changes.
     *
     * @var LiveProp|list<AccountResource>
     */
    #[Computed]
    public LiveProp|array $accounts {
        get => DataResolver::liveReadOf($this->readAccounts(...), [AccountLoginEvent::class]);
    }

    /**
     * Where a card starts its sign-in.
     */
    #[Computed]
    public string $signInHref {
        get => route('accounts.logins.store');
    }

    /**
     * Where Back goes: the projects connected.
     */
    #[Computed]
    public string $backHref {
        get => route('setup.connected');
    }

    /**
     * Where Skip for now and Continue go: the setup's last step.
     */
    #[Computed]
    public string $nextHref {
        get => route('setup.ready');
    }

    /**
     * The step under the app's setup pages.
     */
    public function component(): string
    {
        return 'setups/Accounts';
    }

    protected function title(): string
    {
        return 'Connect an account';
    }

    protected function line(): string
    {
        return 'Optional. Lets agents run on the server while your machine is off.';
    }

    protected function stage(): Option
    {
        return new Some(4);
    }

    protected function stageCount(): int
    {
        return 4;
    }

    protected function back(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Back']));
    }

    protected function options(): array
    {
        return [
            SetupOptionData::ofProvider(new ClaudeAccountProvider(), Icon::Model, 'Sign in with your Claude account.'),
            SetupOptionData::ofProvider(new CodexAccountProvider(), Icon::Terminal, 'Sign in with your OpenAI account.'),
        ];
    }

    // ----------[ Internals ]----------

    /**
     * The actor's newest sign-in while it still runs.
     *
     * @return list<AccountLoginResource>
     */
    private function readRunningLogins(): array
    {
        $resource = $this->runningLogin()->map(self::resourceOf(...));

        if ($resource->isDefined()) {
            return [
                $resource->get(),
            ];
        }

        return [];
    }

    /**
     * The sign-in as the page sends it.
     */
    private static function resourceOf(AccountLogin $login): AccountLoginResource
    {
        return $login->asResource();
    }

    /**
     * The actor's newest sign-in while it still runs.
     *
     * @return Option<AccountLogin>
     */
    private function runningLogin(): Option
    {
        $newest = AccountLogin::query()->ofActorNewestFirst($this->current->actor())->option();

        return $newest->filter(static fn (AccountLogin $login): bool => $login->status->isLive());
    }

    /**
     * The signing-in step for the actor's sign-in that still runs.
     *
     * @return list<SetupStepLayoutData>
     */
    private function readSigningLayouts(): array
    {
        $layout = $this->runningLogin()->map($this->signingLayoutOf(...));

        if ($layout->isDefined()) {
            return [
                $layout->get(),
            ];
        }

        return [];
    }

    /**
     * The signing-in step titled for the sign-in's provider.
     */
    private function signingLayoutOf(AccountLogin $login): SetupStepLayoutData
    {
        $providerName = $login->provider->label();

        return SetupStepLayoutData::ofHeading("Sign in to {$providerName}", 'Continue in the new tab.', true);
    }

    /**
     * The step that shows the accounts connected.
     */
    private function buildConnectedLayout(): SetupStepLayoutData
    {
        return SetupStepLayoutData::ofHeading('Account connected', 'Agents on the server use your account.', false);
    }

    /**
     * Every account the journal holds.
     *
     * @return list<AccountResource>
     */
    private function readAccounts(): array
    {
        $accounts = Account::query()->get();

        return $accounts->map(static fn (Account $account): AccountResource => $account->asResource())->values()->all();
    }
}
