<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Agents\Enums\AccessType;
use App\Bus\Support\Validation\ValidationOnRead;
use App\Sessions\Data\StopConditions;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\StartsWith;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One protected command whose exit must be zero before a subagent may finish: an absolute executable run with argv,
 * never a shell line, within its own time and output limits.
 */
#[ValidationOnRead]
#[MapName(SnakeCaseMapper::class)]
final class StopCondition extends Data
{
    public const int DEFAULT_SECONDS = 10;

    public const int OUTPUT_BYTES = 65536;

    /**
     * @param  list<string>  $arguments
     * @param  list<AccessType>  $accessTypes
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        #[StartsWith('/')]
        public readonly string $executable,
        public readonly array $arguments,
        public readonly array $accessTypes,
        public readonly string $directory,
        #[Between(1, StopConditions::MOST_CONDITION_SECONDS)]
        public readonly int $timeoutSeconds,
        #[Between(1, self::OUTPUT_BYTES)]
        public readonly int $outputBytes,
        public readonly string $guidance,
    ) {}

    /**
     * A hash of everything that runs for this condition, so its results name the definition they ran.
     */
    public function definitionDigest(): string
    {
        $definition = json_encode([
            $this->key,
            $this->executable,
            $this->arguments,
            array_map(fn (AccessType $type) => $type->value, $this->accessTypes),
            $this->directory,
            $this->timeoutSeconds,
            $this->outputBytes,
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $definition);
    }
}
