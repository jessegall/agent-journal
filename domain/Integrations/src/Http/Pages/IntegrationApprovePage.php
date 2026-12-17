<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\DialogPageLayout;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\IntegrationTokenFormData;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Http\Resolvers\IntegrationApprovalResolver;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Approving what an account's service may read, over the account's page, with a fresh token of the same account.
 */
#[TypeScript]
#[Route('/integrations/{integration}/approve', 'integrations.approve')]
final class IntegrationApprovePage extends DialogPageLayout
{
    #[Hidden, FromContainer(IntegrationRequest::class)]
    public IntegrationRequest $request;

    /**
     * What the approval lets the journal read and its token field.
     */
    #[DataResolver(IntegrationApprovalResolver::class)]
    public ClosureLazy|IntegrationTokenFormData $tokenForm;

    #[Override]
    protected function dialogTitle(): string
    {
        return __('integrations.approve.title');
    }

    #[Override]
    protected function bodyPath(): string
    {
        return 'components/account/IntegrationTokenForm';
    }

    #[Override]
    protected function closeHref(): string
    {
        return route('integrations.show', $this->request->recordId());
    }
}
