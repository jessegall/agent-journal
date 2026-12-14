<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Domain\Chat\Enums\MessageDelivery;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far a message the viewer wrote has come, with its label.
 */
#[TypeScript]
final class MessageDeliveryData extends JournalData
{
    public function __construct(
        public readonly MessageDelivery $state,
        public readonly string $label,
        public readonly bool $isRead,
    ) {}

    /**
     * The state with its label.
     */
    public static function of(MessageDelivery $state): self
    {
        return new self($state, $state->label(), $state->isRead());
    }
}
