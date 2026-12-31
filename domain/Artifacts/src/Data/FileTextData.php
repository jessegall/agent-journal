<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;

/**
 * The text of one file, or why it is not shown.
 */
final class FileTextData extends JournalData
{
    public function __construct(
        public readonly string $path,
        public readonly string|Optional $textOfFile = new Optional(),
        public readonly string|Optional $notShown = new Optional(),
    ) {}
}
