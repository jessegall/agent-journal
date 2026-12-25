<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Dialogs\StepDialog;
use Domain\Integrations\Data\LimitChatsFormData;
use Domain\Integrations\Http\Resolvers\LimitChatsResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Limits the older chats of an account to the repository of their project, with a tick for each.
 */
#[TypeScript]
#[StepComponent('components/account/LimitChatsForm')]
#[Policy(IntegrationAccount::class, Authorize::Update)]
final class LimitChatsDialog extends StepDialog
{
    /**
     * The chats, each with its project.
     */
    #[DataResolver(LimitChatsResolver::class)]
    public ClosureLazy|LimitChatsFormData $limitForm;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('integrations.limit_chats.title');
    }
}
