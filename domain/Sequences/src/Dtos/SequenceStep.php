<?php

declare(strict_types=1);

namespace Domain\Sequences\Dtos;

use App\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One step of a stored sequence as the editor sends it and a command carries it: its id, its title, when it runs and
 * when it is done.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class SequenceStep extends Dto
{
    public function __construct(
        #[ExternalId('the sequence editor')]
        #[Required, Max(SequenceEdit::TEXT_CHARACTER_LIMIT)]
        public readonly string $id,
        #[Required, Max(SequenceEdit::TEXT_CHARACTER_LIMIT)]
        public readonly string $title,
        #[Required, Max(SequenceEdit::TEXT_CHARACTER_LIMIT)]
        public readonly string $runsWhen,
        #[Required, Max(SequenceEdit::TEXT_CHARACTER_LIMIT)]
        public readonly string $doneWhen,
        #[Ulid]
        public readonly string|null $conditionScript = null,
        #[Ulid]
        public readonly string|null $actionScript = null,
    ) {}
}
