<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One labelled value of a record a reader shows, such as a record's status; a copyable one, such as a line to run, is
 * drawn with a copy button beside it, a time is shown in the viewer's own time zone, and one with a change is changed
 * where it stands.
 */
#[TypeScript]
final class ReaderFieldData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $value,
        public readonly bool $isCopyable,
        public readonly bool $isTime,
        public readonly string|Optional $href = new Optional(),
        public readonly FieldChangeData|Optional $change = new Optional(),
        public readonly bool|Optional $isDayTime = new Optional(),
    ) {}
}
