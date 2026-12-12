<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Login\LoginHeaderDataResolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\Data\SetupHeaderData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first setup's accounts step: the accounts agents run on, a form that connects one from a pasted secret, and every
 * text it shows.
 */
#[TypeScript]
final class AccountsSetupPage extends PageObject
{
    #[DataResolver(LoginHeaderDataResolver::class)]
    public ClosureLazy|SetupHeaderData $header;

    #[DataResolver(AccountsSetupLayoutDataResolver::class)]
    public ClosureLazy|SetupStepLayoutData $layout;

    /**
     * @var ClosureLazy|list<AccountResource>
     */
    #[DataCollectionOf(AccountResource::class)]
    #[DataResolver(ConnectedAccountsResolver::class)]
    public ClosureLazy|array $accounts;

    public string $labelLabel = 'Name';

    public string $labelHint = 'A name to tell this account from others, such as Work.';

    public string $secretLabel = 'Secret';

    public string $claudeSecretHint = 'Run claude setup-token on a machine where you use Claude, and paste the token it prints.';

    public string $codexSecretHint = 'Paste an OpenAI API key.';

    public string $connectedTitle = 'Connected';

    public string $doneLabel = 'Done';

    /**
     * Where Done goes: the setup's last step.
     */
    #[Computed]
    public string $doneHref {
        get => route('setup.ready');
    }

    public string $connectingLabel = 'Connecting';

    /**
     * The accounts step under the app's setup pages.
     */
    public function component(): string
    {
        return 'setups/Accounts';
    }
}
