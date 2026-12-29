<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\ShippedPartData;
use Domain\Instructions\Data\ShippedInstructionActionsData;
use Domain\Instructions\Http\Resolvers\ShippedInstructionActionsResolver;
use Domain\Instructions\Http\Resolvers\ShippedInstructionOriginalsResolver;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Instructions\Http\Layouts\ShippedInstructionPageLayout;
use Domain\Instructions\Http\Requests\InstructionBuiltInRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One instruction the journal or a domain ships, on its full page. It is only read.
 */
#[TypeScript]
#[Route('/instructions/built-in/{piece}', 'instructions.built-in')]
#[PageRequest(InstructionBuiltInRequest::class)]
final class ShippedInstructionShowPage extends ShippedInstructionPageLayout
{
    /**
     * The changed text beside the original, read when a user asks to see it.
     *
     * @var OptionalProp|list<ShippedPartData>
     */
    #[DataCollectionOf(ShippedPartData::class)]
    #[DataResolver(ShippedInstructionOriginalsResolver::class)]
    public OptionalProp|array $originals;

    /**
     * What a user does with the piece, read when its menu opens.
     *
     * @var OptionalProp|list<ShippedInstructionActionsData>
     */
    #[DataCollectionOf(ShippedInstructionActionsData::class)]
    #[DataResolver(ShippedInstructionActionsResolver::class)]
    public OptionalProp|array $shippedActions;
}
