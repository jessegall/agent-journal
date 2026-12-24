<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Optional;

/**
 * The text to write at the given version, whole or in place of one piece.
 */
final class WriteFolderFileData extends CommandData
{
    public function __construct(
        #[MapInputName('file_path')]
        public readonly string $filePath,
        public readonly string $version,
        public readonly string $text = '',
        public readonly string|Optional $replace = new Optional(),
    ) {}
}
