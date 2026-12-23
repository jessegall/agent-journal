<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Http\Layouts\IntegrationsPageLayout;
use Domain\Integrations\Http\Requests\IntegrationListRequest;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Http\Resolvers\IntegrationListResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A list a service declares, read with the viewer's own account, beside the integrations.
 */
#[TypeScript]
#[Policy(IntegrationAccount::class, Authorize::Read)]
#[Route('/integrations/{integration}/lists/{tool}', 'integrations.list')]
#[PageRequest(IntegrationListRequest::class)]
final class IntegrationListPage extends IntegrationsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(IntegrationRequest::class)]
    public IntegrationRequest $request;

    /**
     * The list's items, or what keeps it from being read.
     */
    #[DataResolver(IntegrationListResolver::class, reloadSignals: [IntegrationAccountEvent::class])]
    public LiveProp|RecordReaderData $reader;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        $account = $this->request->account();

        return [
            BreadcrumbData::to(__('integrations.title'), route('integrations.index')),
            BreadcrumbData::to($account->title(), route('integrations.show', $account->id)),
        ];
    }
}
