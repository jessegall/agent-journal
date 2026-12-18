<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\DialogPageLayout;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\IntegrationTokenFormData;
use Domain\Integrations\Http\Requests\IntegrationTokenRequest;
use Domain\Integrations\Http\Resolvers\IntegrationTokenResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Connecting a service with a token: a new account, or the account an agent requested, over the integrations.
 */
#[TypeScript]
#[Route('/integrations/connect/{provider}/{integration?}', 'integrations.token')]
final class IntegrationTokenPage extends DialogPageLayout
{
    #[Hidden, FromContainer(IntegrationTokenRequest::class)]
    public IntegrationTokenRequest $request;

    /**
     * What connecting the service lets the journal do, and its token field.
     */
    #[DataResolver(IntegrationTokenResolver::class)]
    public ClosureLazy|IntegrationTokenFormData $tokenForm;

    #[Override]
    protected function dialogTitle(): string
    {
        return __('integrations.token.title', ['name' => $this->request->service()->name]);
    }

    #[Override]
    protected function bodyPath(): string
    {
        return 'components/account/IntegrationTokenForm';
    }

    #[Override]
    protected function closeHref(): string
    {
        return $this->request->target()
            ->map(static fn (IntegrationAccount $account): string => route('integrations.show', $account->id))
            ->getOrCall(static fn (): string => route('integrations.index'));
    }
}
