<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A model knows nothing of commands: no Models class imports from the bus, its contracts or a Commands namespace. The
 * command rule records store commands themselves. Each fault is "path<TAB>fault".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ModelCommandBoundaryValidator extends ArchitectureValidator
{
    private const string COMMAND_IMPORT = '/^use (App\\\\Bus|App\\\\Contracts\\\\Bus|[A-Za-z\\\\]*\\\\Commands)\\\\/m';

    private const string COMMAND_RECORDS = '/app/Shell/Models/';

    private const string MODEL_FILE = '~^(?:app/[^/]+|domain/[^/]+/src)/Models/~';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'model-command-boundary:1';
    }

    public function collect(ParsedFile $file): array
    {
        // Matched from the project folder, which the container itself names app.
        $path = substr($file->path, strlen(base_path()) + 1);
        $isModel = self::regexMatch(self::MODEL_FILE, $path) === 1;
        $isRecord = str_contains($file->path, self::COMMAND_RECORDS);

        if (! $isModel || $isRecord || self::regexMatch(self::COMMAND_IMPORT, $file->code) !== 1) {
            return [];
        }

        return ["{$path}\timports from the bus or a Commands namespace"];
    }

    public function message(): string
    {
        return 'A model never imports from the bus or a Commands namespace.';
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
                return [new FixtureCase('a model outside a models folder is not judged', ['tests/Deprecated/Fixtures/ModelCommandBoundaryValidator/KeepsAway.php'], [])];
            }
        };
    }
}
