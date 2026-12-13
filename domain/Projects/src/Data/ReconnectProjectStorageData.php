<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The folder a project takes again, at the path it had or at its new one.
 */
final class ReconnectProjectStorageData extends JournalData
{
    public function __construct(
        #[Max(1000), Regex('~^/[^"\\\\\\x00-\\x1f]+$~')]
        public readonly string $folder,
    ) {}
}
