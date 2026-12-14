<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Http\Layouts\IntegrationsPageLayout;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One integration account beside the list, with the line that connects it while it waits and its imports. Opening it
 * changes nothing.
 */
#[TypeScript]
#[Route('/integrations/{integration}', 'integrations.show')]
final class IntegrationShowPage extends IntegrationsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(IntegrationRequest::class)]
    public IntegrationRequest $request;

    #[RecordReader(IntegrationRequest::class)]
    public ClosureLazy|RecordReaderData $reader;
}
