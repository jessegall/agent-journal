<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Plans\Http\Layouts\PlansPageLayout;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Http\Resolvers\PlanReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One plan beside the list, with its phases and the ids of their tasks. Opening it changes nothing.
 */
#[TypeScript]
final class PlanShowPage extends PlansPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(PlanRequest::class)]
    public PlanRequest $request;

    #[DataResolver(PlanReaderResolver::class)]
    public RecordReaderData $reader;
}
