<?php

declare(strict_types=1);

namespace Domain\Comments\Dtos;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Data\TextSelection;
use App\Deprecated\Support\RecordReference;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\RequiredWith;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Where one comment of a record points, as asked for, with an optional span of lines to read instead of the default
 * window.
 *
 * @deprecated
 */
#[ValidationOnRead]
#[MapInputName(SnakeCaseMapper::class)]
final class CommentLocationRead extends Dto
{
    public function __construct(
        #[Required, Max(64)]
        public readonly string $target,
        #[Required, Ulid]
        public readonly string $comment,
        #[Min(1), RequiredWith('last_line')]
        public readonly int|null $firstLine = null,
        #[Min(1), RequiredWith('first_line')]
        public readonly int|null $lastLine = null,
    ) {}

    public function record(RecordRegistry $records): RecordIdentity
    {
        return $records->identify(RecordReference::parse($this->target));
    }

    public function selection(): TextSelection
    {
        if ($this->firstLine === null) {
            return TextSelection::from([]);
        }

        return TextSelection::from(['firstLine' => $this->firstLine, 'lastLine' => $this->lastLine]);
    }
}
