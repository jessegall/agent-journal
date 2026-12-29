<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Instructions\Data\ShippedInstructionActionsData;
use Domain\Instructions\Http\Layouts\ShippedInstructionPageLayout;
use Domain\Instructions\Http\Requests\InstructionBuiltInRequest;
use Domain\Instructions\Http\Resolvers\ShippedInstructionActionsResolver;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One instruction the journal or a domain ships, on its full page, where a user writes their own text of it.
 */
#[TypeScript]
#[Route('/instructions/built-in/{piece}', 'instructions.built-in')]
#[PageRequest(InstructionBuiltInRequest::class)]
final class ShippedInstructionShowPage extends ShippedInstructionPageLayout
{
    /**
     * What a user does with the piece, read when its menu opens.
     *
     * @var OptionalProp|list<ShippedInstructionActionsData>
     */
    #[DataCollectionOf(ShippedInstructionActionsData::class)]
    #[DataResolver(ShippedInstructionActionsResolver::class)]
    public OptionalProp|array $shippedActions;
}
