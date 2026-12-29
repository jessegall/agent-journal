<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Instructions\Data\ShippedInstructionActionsData;
use Domain\Instructions\Http\Requests\ShippedInstructionRequest;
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
        $actions = [];

        foreach ($this->request->record() as $instruction) {
            $actions[] = ShippedInstructionActionsData::fromShippedInstruction($instruction);
        }

        return $actions;
    }
}
