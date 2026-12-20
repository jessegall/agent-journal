<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Dialogs\StepDialog;
use Domain\Integrations\Data\IntegrationTokenFormData;
use Domain\Integrations\Http\Resolvers\IntegrationApprovalResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Approves what the journal reads with an account, by giving its token again.
 */
#[TypeScript]
#[Policy(IntegrationAccount::class, Authorize::Update)]
#[StepComponent('components/account/IntegrationTokenForm')]
final class ReadApprovalDialog extends StepDialog
{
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
        return __('integrations.approve.title');
    }
}
