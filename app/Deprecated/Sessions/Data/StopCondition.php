<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use App\Deprecated\Shell\Enums\ShellAccess;
use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\StartsWith;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Sessions\Data\StopConditionList;

/**
 * One protected command whose exit must be zero before a subagent may finish: an absolute executable run with argv,
 * never a shell line, within its own time and output limits.
 *
 * @deprecated
 */
#[ValidationOnRead]
#[MapName(SnakeCaseMapper::class)]
final class StopCondition extends Data
{
    public const int DEFAULT_SECONDS = 10;

    public const int OUTPUT_BYTES = 65536;

    /**
     * @param  list<string>  $arguments
     * @param  list<ShellAccess>  $accessTypes
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        #[StartsWith('/')]
        public readonly string $executable,
        public readonly array $arguments,
        public readonly array $accessTypes,
        public readonly string $folder,
        #[Between(1, StopConditionList::MOST_CONDITION_SECONDS)]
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
            array_map(fn (ShellAccess $type) => $type->value, $this->accessTypes),
            $this->folder,
            $this->timeoutSeconds,
            $this->outputBytes,
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $definition);
    }
}
