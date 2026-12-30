<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\Option;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Support\Number;

/**
 * Writes the source of a version as one text.
 */
final readonly class SourceFile
{
    public function __construct(private ArtifactDisk $disk) {}

    /**
     * Each file under a line with its name; a font or other bytes that are no text only as its name and size.
     */
    public function write(Artifact $artifact, int $number): void
    {
        foreach ($artifact->filesAt($number)->sortKeys() as $path => $file) {
            $text = Option::when(
                ! $file->type->is(ArtifactFileType::Font),
                fn (): string => $this->disk->read($file->digest),
            )
                ->filter(static fn (string $read): bool => mb_check_encoding($read, 'UTF-8'));

            foreach ($text as $read) {
                echo "==== {$path} ====\n", rtrim($read, "\n"), "\n\n";

                continue 2;
            }

            $size = Number::fileSize($file->size);

            echo __('artifacts.source.left_out', [
                'path' => $path,
                'size' => $size,
            ]), "\n\n";
        }
    }
}
