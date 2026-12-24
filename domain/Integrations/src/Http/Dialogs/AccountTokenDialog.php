<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Some;
use App\Http\Attributes\StepComponent;
use App\Http\Dialogs\StepDialog;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Data\IntegrationTokenFormData;
use Domain\Integrations\Http\Support\IntegrationTokenFormReader;
use Domain\Integrations\Models\IntegrationAccount;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Connects an account that waits for its token.
 */
#[TypeScript]
#[Policy(IntegrationAccount::class, Authorize::Read)]
#[StepComponent('components/account/IntegrationTokenForm')]
final class AccountTokenDialog extends StepDialog
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    #[Hidden, FromContainer(IntegrationTokenFormReader::class)]
    public IntegrationTokenFormReader $forms;

    /**
     * What the token lets the journal do, and the field it is pasted in.
     */
    #[Computed]
    public ClosureLazy|IntegrationTokenFormData $tokenForm {
        get => Lazy::closure($this->form(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        $account = $this->account();
        $service = $account->service();

        return __('integrations.token.title', ['name' => $service->name]);
    }

    /**
     * The form of the account's service, for that account.
     */
    private function form(): IntegrationTokenFormData
    {
        $account = $this->account();

        return $this->forms->formOf($account->service(), new Some($account));
    }

    /**
     * The account the dialog is about.
     */
    private function account(): IntegrationAccount
    {
        return IntegrationAccount::query()->findOrFail($this->request->recordId());
    }
}
