<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Resolvers;

use App\Http\Data\ShippedPartData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Instructions\Data\ShippedInstructionActionsData;
use Domain\Instructions\Http\Requests\ShippedInstructionRequest;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Shipping\ShippedInstructions;
use Domain\Instructions\Support\InstructionPartTexts;
use Override;

/**
 * The user's text of the piece the address names beside what the journal ships.
 *
 * @implements PageResolver<list<ShippedPartData>>
 */
final readonly class ShippedInstructionOriginalsResolver implements PageResolver
{
    public function __construct(
        private ShippedInstructionRequest $request,
        private ShippedInstructions $shipped,
        private InstructionPartTexts $texts,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $key = $this->request->piece()->key;
        $parts = [];

        foreach ($this->request->record() as $instruction) {
            foreach ($this->shipped->pieceOfKey($key) as $piece) {
                $parts = ShippedPartData::changedIn(
                    $instruction,
                    ShippedInstruction::versionOf($piece),
                    ShippedInstructionActionsData::partLabels(),
                    $this->texts,
                    ShippedInstructionActionsData::shippedCommands(),
                    $instruction->id,
                );
            }
        }

        return $parts;
    }
}
