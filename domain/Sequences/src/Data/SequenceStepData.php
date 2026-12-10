<?php

declare(strict_types=1);

namespace Domain\Sequences\Data;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One step of a sequence definition as the editor holds it: its own id, which names it in an error, its title, when it
 * runs and when it is done.
 *
 * @deprecated
 */
#[TypeScript]
#[MapInputName(SnakeCaseMapper::class)]
final class SequenceStepData extends Data
{
    public const int TEXT_CHARACTER_LIMIT = 255;

    public function __construct(
        #[ExternalId('the sequence editor')]
        #[Required, Max(self::TEXT_CHARACTER_LIMIT)]
        public readonly string $id,
        #[Required, Max(self::TEXT_CHARACTER_LIMIT)]
        public readonly string $title,
        #[Required, Max(self::TEXT_CHARACTER_LIMIT)]
        public readonly string $runsWhen,
        #[Required, Max(self::TEXT_CHARACTER_LIMIT)]
        public readonly string $doneWhen,
        #[Ulid]
        public readonly string|null $conditionScript = null,
        #[Ulid]
        public readonly string|null $actionScript = null,
    ) {}
}
