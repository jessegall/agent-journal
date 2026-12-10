<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * One record as the reader beside its list shows it: its title, a line under it, its fields, a body of text and
 * titled sections of lines.
 */
final class RecordReaderData extends Data
{
    /**
     * @param  list<ReaderFieldData>  $fields
     * @param  list<ReaderSectionData>  $sections
     */
    public function __construct(
        public readonly string $title,
        public readonly string|Optional $subtitle,
        #[DataCollectionOf(ReaderFieldData::class)]
        public readonly array $fields,
        public readonly string|Optional $body,
        #[DataCollectionOf(ReaderSectionData::class)]
        public readonly array $sections = [],
    ) {}
}
