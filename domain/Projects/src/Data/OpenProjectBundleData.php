<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Domain\Projects\Enums\BundleSource;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Optional;

/**
 * Which branch to send from an agent's project and which run can pack it.
 */
final class OpenProjectBundleData extends CommandData
{
    public function __construct(
        public readonly string $sourceRunId,
        public readonly string $readerRunId,
        #[Regex('/\Ajournal\/[a-z0-9-]{1,63}\z/')]
        public readonly string $branch,
        public readonly BundleSource $source,
        #[Regex('/\A[a-f0-9]{7,64}\z/i')]
        public readonly string|Optional $requestedCommit = new Optional(),
    ) {}

    /**
     * The validated request for the given source and reader.
     */
    public static function new(
        string $sourceRunId,
        string $readerRunId,
        string $branch,
        BundleSource $source,
        string|Optional $requestedCommit = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
