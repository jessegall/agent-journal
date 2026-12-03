<?php

declare(strict_types=1);

namespace Domain\Sequences\Dtos;

use App\Bus\Support\Validation\ValidationOnRead;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Dto;

/**
 * What the sequence editor saves: the name, the version it opened when it edits one, the steps in order, and the
 * project a new one's dialog chose.
 */
#[ValidationOnRead]
final class SequenceEdit extends Dto
{
    /**
     * The most characters a sequence's name or a step's text holds.
     */
    public const int TEXT_CHARACTER_LIMIT = 255;

    /**
     * @param  list<SequenceStep>  $steps
     */
    public function __construct(
        #[Required, Max(self::TEXT_CHARACTER_LIMIT)]
        public readonly string $name,
        #[Present, DataCollectionOf(SequenceStep::class)]
        public readonly array $steps,
        #[Nullable, Min(1)]
        public readonly int $version = 0,
        #[Max(64)]
        public readonly string|null $project = null,
    ) {}
}
