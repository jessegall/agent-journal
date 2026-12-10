<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model, an enum or an attribute sits in the folder of its subject or kind, such as app/Messages/Models/Message.php,
 * never directly in app/Models, app/Enums or app/Attributes. Each fault names the folder and the file.
 *
 * @extends ArchitectureValidator<array{folder: string, file: string}>
 */
final readonly class SubjectFolderValidator extends ArchitectureValidator
{
    private const array FOLDERS = ['Models', 'Enums', 'Attributes'];

    public function key(): string
    {
        return 'subject-folders:1';
    }

    public function paths(): array
    {
        return array_map(fn (string $folder) => base_path("app/{$folder}"), self::FOLDERS);
    }

    public function collect(ParsedFile $file): array
    {
        $directory = dirname($file->path);

        foreach (self::FOLDERS as $folder) {
            if ($directory === base_path("app/{$folder}")) {
                return [['folder' => $folder, 'file' => basename($file->path)]];
            }
        }

        return [];
    }

    public function message(): string
    {
        return 'Move each into the folder of its subject.';
    }
}
