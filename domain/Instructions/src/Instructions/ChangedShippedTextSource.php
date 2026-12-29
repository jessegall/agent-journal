<?php

declare(strict_types=1);

namespace Domain\Instructions\Instructions;

use App\Engine\Instructions\Contracts\ShippedTextSource;
use Domain\Instructions\Models\ShippedInstruction;
use Override;

/**
 * The texts users wrote over shipped pieces of instructions.
 */
final readonly class ChangedShippedTextSource implements ShippedTextSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changedTexts(): array
    {
        return ShippedInstruction::query()->changedFromShipped()->pluck('body', 'shipped_key')->all();
    }
}
