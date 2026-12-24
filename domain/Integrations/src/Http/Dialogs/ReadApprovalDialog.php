<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Dialogs\StepDialog;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Data\IntegrationTokenFormData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Resolvers\IntegrationApprovalResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Approves what the journal reads with an account, by giving its token again; for reads that are approved it puts a new
 * token in the place of the saved one, such as one that expired.
 */
#[TypeScript]
#[Policy(IntegrationAccount::class, Authorize::Update)]
#[StepComponent('components/account/IntegrationTokenForm')]
final class ReadApprovalDialog extends StepDialog
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    /**
     * What the token lets the journal do, and the field it is pasted in.
     */
    #[DataResolver(IntegrationApprovalResolver::class)]
    public ClosureLazy|IntegrationTokenFormData $tokenForm;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        $account = IntegrationAccount::query()->findOrFail($this->request->recordId());

        if ($account->readiness()->is(IntegrationReadiness::Ready)) {
            return __('integrations.new_token.title');
        }

        return __('integrations.approve.title');
    }
}
