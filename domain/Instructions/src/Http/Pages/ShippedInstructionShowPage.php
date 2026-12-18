<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Screens\Attributes\Route;
use Domain\Instructions\Http\Layouts\InstructionsPageLayout;
use Domain\Instructions\Http\Resolvers\ShippedInstructionReaderResolver;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One piece of instructions the journal or a domain ships, read only, beside the list of pieces users wrote.
 */
#[TypeScript]
#[Route('/instructions/built-in/{piece}', 'instructions.built-in')]
final class ShippedInstructionShowPage extends InstructionsPageLayout
{
    #[DataResolver(ShippedInstructionReaderResolver::class)]
    public ClosureLazy|RecordReaderData $reader;

    #[Override]
    protected function slotComponent(): Option
    {
        return self::recordReader();
    }
}
