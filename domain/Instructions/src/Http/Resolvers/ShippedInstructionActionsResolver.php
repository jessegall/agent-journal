<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Instructions\Data\ShippedInstructionActionsData;
use Domain\Instructions\Http\Requests\ShippedInstructionRequest;
use Domain\Instructions\Models\ShippedInstruction;
use Override;

/**
 * What a user does with the shipped piece the address names; nothing before the journal has its record.
 *
 * @implements PageResolver<list<ShippedInstructionActionsData>>
 */
final readonly class ShippedInstructionActionsResolver implements PageResolver
{
    public function __construct(private ShippedInstructionRequest $request) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $key = $this->request->piece()->key;
        $actions = [];

        foreach (ShippedInstruction::query()->shippedAs($key)->option() as $instruction) {
            $actions[] = ShippedInstructionActionsData::fromShippedInstruction($instruction);
        }

        return $actions;
    }
}
