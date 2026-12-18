<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Http\Layouts\IntegrationsPageLayout;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Http\Resolvers\IntegrationListResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A list a service declares, read with the viewer's own account, beside the integrations.
 */
#[TypeScript]
#[Route('/integrations/{integration}/lists/{tool}', 'integrations.list')]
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
}
