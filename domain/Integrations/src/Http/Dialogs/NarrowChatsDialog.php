<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Dialogs\StepDialog;
use Domain\Integrations\Data\NarrowChatsFormData;
use Domain\Integrations\Http\Resolvers\NarrowChatsResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Limits the older chats of an account to the repository of their project, with a tick for each.
 */
#[TypeScript]
#[Policy(IntegrationAccount::class, Authorize::Update)]
#[StepComponent('components/account/NarrowChatsForm')]
final class NarrowChatsDialog extends StepDialog
{
    /**
     * The chats, each with its project.
     */
    #[DataResolver(NarrowChatsResolver::class)]
    public ClosureLazy|NarrowChatsFormData $narrowForm;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('integrations.narrow_chats.title');
    }
}
