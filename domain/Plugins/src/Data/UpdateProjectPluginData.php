<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * What an update of a project's release is confirmed with: the digest of the release that was reviewed and the
 * revision of the project's grant the comparison was read on.
 */
final class UpdateProjectPluginData extends CommandData
{
    public function __construct(
        #[Max(80)]
        public readonly string $reviewedDigest,
        #[Min(0)]
        public readonly int $seenRevision,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $reviewedDigest, int $seenRevision): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
