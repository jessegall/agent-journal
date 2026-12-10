<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Core's data classes sit in a folder of their subject under app/Data, such as app/Data/Messages, never loose in
 * app/Data itself. Each fault is the file's name; a rule given a folder judges that folder instead of app/Data.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class LooseDataValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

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

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a loose data class is pointed out', ['tests/Fixtures/DataFolders'], ['LooseData.php'], judge: new LooseDataValidator(base_path('tests/Fixtures/DataFolders')))];
            }
        };
    }
}
