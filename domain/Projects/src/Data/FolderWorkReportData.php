<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Optional;

/**
 * What became of a command in a machine's folder, as an agent reads it.
 */
final class FolderWorkReportData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $status
     * @param  int|Optional  $exitCode
     * @param  string|Optional  $output
     * @param  string|Optional  $note
     */
    public function __construct(
        public readonly string $id,
        public readonly string $status,
        #[MapName('exit_code')]
        public readonly int|Optional $exitCode = new Optional(),
        public readonly string|Optional $output = new Optional(),
        public readonly string|Optional $note = new Optional(),
    ) {}
}
