<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Reads\Dtos;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Data\TextSelection;
use App\Deprecated\Support\RecordReference;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\GreaterThanOrEqualTo;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Prohibited;
use Spatie\LaravelData\Attributes\Validation\Prohibits;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

/**
 * A bounded read of one version of a record's text, as asked for: a span of lines, or one section by its number or
 * heading; the whole text, a bullet list or a search are other reads and are refused here.
 *
 * @deprecated
 */
#[ValidationOnRead]
#[MapInputName(SnakeCaseMapper::class)]
final class TextRead extends Dto
{
    public function __construct(
        #[Required, Max(64)]
        public readonly string $target,
        #[Required, Max(64)]
        public readonly string $version,
        #[Max(200), Prohibits('first_line', 'last_line')]
        public readonly string|null $section = null,
        #[Nullable, Min(1)]
        public readonly int $firstLine = 1,
        #[Min(1), GreaterThanOrEqualTo('first_line')]
        public readonly int|null $lastLine = null,
        #[Prohibited]
        public readonly string|Optional $all = new Optional(),
        #[Prohibited]
        public readonly string|Optional $bullets = new Optional(),
        #[Prohibited]
        public readonly string|Optional $grep = new Optional(),
    ) {}

    public function record(RecordRegistry $records): RecordIdentity
    {
        return $records->identify(RecordReference::parse($this->target));
    }

    public function selection(): TextSelection
    {
        if ($this->section !== null) {
            return TextSelection::from(['section' => $this->section]);
        }

        return TextSelection::from(['firstLine' => $this->firstLine, 'lastLine' => $this->lastLine]);
    }
}
