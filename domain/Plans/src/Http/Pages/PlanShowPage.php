<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Plans\Http\Layouts\PlansPageLayout;
use Domain\Plans\Http\Requests\PlanRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One plan beside the list, with its phases and the ids of their tasks. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/plans/{plan}', 'plans.show')]
final class PlanShowPage extends PlansPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(PlanRequest::class)]
    public PlanRequest $request;

    #[RecordReader(PlanRequest::class)]
    public ClosureLazy|RecordReaderData $reader;
}
