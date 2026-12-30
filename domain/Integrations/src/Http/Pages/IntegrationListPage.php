<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\SelectsRecord;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Events\ProviderReadEvent;
use Domain\Integrations\Http\Layouts\IntegrationAccountPageLayout;
use Domain\Integrations\Http\Requests\IntegrationListRequest;
use Domain\Integrations\Http\Resolvers\IntegrationListResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Inertia\LiveProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A list a service declares, read with the viewer's own account, beside the integrations.
 */
#[TypeScript]
#[PageRequest(IntegrationListRequest::class)]
#[Policy(IntegrationAccount::class, Authorize::Read)]
#[Route('/integrations/{integration}/lists/{tool}', 'integrations.list')]
final class IntegrationListPage extends IntegrationAccountPageLayout
{
    use SelectsRecord;

    /**
     * The list's items, or what keeps it from being read.
     */
    #[DataResolver(
        IntegrationListResolver::class,
        reloadSignals: [IntegrationAccountEvent::class, ProviderReadEvent::class],
    )]
    public LiveProp|RecordReaderData $reader;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::recordReader();
    }
}
