<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\ScrollReadStatus;
use Domain\Chat\Support\Wire\EncodedCard;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\References\CustomReference;

/**
 * One page of a conversation's dock: the cards the viewer may see, in placement order, the token that asks for more,
 * which reads the same at the end, and whether placements past this page are left.
 *
 * @deprecated
 */
#[TypeScript]
final class DockPageData extends Data
{
    /**
     * @param  list<EncodedCard|OversizedDockCardData>  $cards
     */
    public function __construct(
        #[LiteralTypeScriptType(
            '(%DockCardEnvelope% | %OversizedDockCardData%)[]',
            references: [
                'DockCardEnvelope' => new CustomReference('docking', 'DockCardEnvelope'),
                'OversizedDockCardData' => OversizedDockCardData::class,
            ],
        )]
        public readonly array $cards,
        public readonly string $more,
        public readonly bool $hasMore,
        public readonly ScrollReadStatus|Optional $status = new Optional(),
        public readonly string|Optional $scope = new Optional(),
        public readonly int|Optional $requestId = new Optional(),
    ) {}
}
