<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Http\Pages\Contracts\CreatedAddress;
use Override;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a draft became when it was turned on: its automation, and whether that still waits for an approval.
 */
final class TurnedOnDraftData extends JournalData implements CreatedAddress
{
    public function __construct(
        #[Ulid]
        public readonly string $automationId,
        public readonly bool $needsDecision,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createdAddress(): string
    {
        return route('automations.show', $this->automationId);
    }
}
