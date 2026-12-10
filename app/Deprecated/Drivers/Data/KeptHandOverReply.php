<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Data;

use App\Agents\Exceptions\StartRefused;
use App\Deprecated\Drivers\Enums\KeptHandOverOutcome;
use Spatie\LaravelData\Data;
use App\Deprecated\Drivers\Data\KeptSubmission;

/**
 * The driver owner's reply to a hand-over: where the turn runs when taken, or why it was refused.
 *
 * @deprecated
 */
final class KeptHandOverReply extends Data
{
    public function __construct(
        public readonly KeptHandOverOutcome $outcome,
        public readonly KeptSubmission|null $submission = null,
        public readonly string|null $refusal = null,
    ) {}

    public static function taken(KeptSubmission $submission): self
    {
        return new self(KeptHandOverOutcome::Taken, submission: $submission);
    }

    public static function refused(string $reason): self
    {
        return new self(KeptHandOverOutcome::Refused, refusal: $reason);
    }

    /**
     * Where the turn runs.
     *
     * @throws StartRefused when the owner refused the turn
     */
    public function submission(): KeptSubmission
    {
        return $this->submission ?? throw StartRefused::keptDriverUnavailable("{$this->refusal}");
    }
}
