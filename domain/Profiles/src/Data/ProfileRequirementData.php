<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Domain\Profiles\Attributes\UnchainedLine;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * A command that must pass before an agent of the profile stops.
 */
final class ProfileRequirementData extends JournalData
{
    public function __construct(
        #[Max(60)]
        public readonly string $name,
        #[Max(500), UnchainedLine]
        public readonly string $command,
    ) {}
}
