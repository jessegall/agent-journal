<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a container's log: when it was written, when the log says so, and its text.
 */
#[TypeScript]
final class LogLineData extends JournalData
{
    public function __construct(
        public readonly string|null $time,
        public readonly string $text,
    ) {}
}
