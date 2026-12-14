<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Instructions\Http\Layouts\InstructionsPageLayout;
use Domain\Instructions\Http\Requests\InstructionRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One piece of instructions beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/instructions/{instruction}', 'instructions.show')]
final class InstructionShowPage extends InstructionsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(InstructionRequest::class)]
    public InstructionRequest $request;

    #[RecordReader(InstructionRequest::class)]
    public ClosureLazy|RecordReaderData $reader;
}
