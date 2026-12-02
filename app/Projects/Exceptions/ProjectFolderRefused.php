<?php

declare(strict_types=1);

namespace App\Projects\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Concerns\RendersRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A folder that cannot be connected: the installation does not export it, or another project holds it.
 */
final class ProjectFolderRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    private function __construct(string $message, private readonly RefusalCode $codeForRefusal)
    {
        parent::__construct($message);
    }

    public static function unknownExport(string $export): self
    {
        return new self("The installation exports no folder {$export}: add it to the export list first.", RefusalCode::RecordUnavailable);
    }

    public static function exportTaken(string $export): self
    {
        return new self("The exported folder {$export} already belongs to another project.", RefusalCode::Conflict);
    }

    public function refusalCode(): RefusalCode
    {
        return $this->codeForRefusal;
    }

    protected function status(): int
    {
        if ($this->codeForRefusal === RefusalCode::Conflict) {
            return 409;
        }

        return 422;
    }
}
