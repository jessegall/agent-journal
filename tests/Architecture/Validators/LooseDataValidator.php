<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Core's data classes sit in a folder of their subject under app/Data, such as app/Data/Messages, never loose in
 * app/Data itself. Each fault is the file's name; a rule given a folder judges that folder instead of app/Data.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class LooseDataValidator extends ArchitectureValidator
{
    public function __construct(private string $folder = '') {}

    public function key(): string
    {
        return 'loose-data:1:'.$this->folder;
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return [$this->judgedFolder()];
    }

    public function collect(ParsedFile $file): array
    {
        return dirname($file->path) === $this->judgedFolder() ? [basename($file->path)] : [];
    }

    public function message(): string
    {
        return 'Move each data class into a folder of its subject under app/Data.';
    }

    private function judgedFolder(): string
    {
        return $this->folder === '' ? app_path('Data') : $this->folder;
    }
}
