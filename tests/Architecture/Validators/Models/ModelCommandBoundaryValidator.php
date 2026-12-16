<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model knows nothing of commands: no Models class imports from the bus, its contracts or a Commands namespace. The
 * command rule records store commands themselves. Each fault is "path<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class ModelCommandBoundaryValidator extends CodeValidator
{
    /**
     * The command import.
     */
    private const string COMMAND_IMPORT = '/^use (App\\\\Bus|App\\\\Contracts\\\\Bus|[A-Za-z\\\\]*\\\\Commands)\\\\/m';

    /**
     * The command records.
     */
    private const string COMMAND_RECORDS = '/app/Shell/Models/';

    /**
     * The model file.
     */
    private const string MODEL_FILE = '~^(?:app/[^/]+|domain/(?:Core/)?[^/]+/src)/Models/~';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'model-command-boundary:1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        // Matched from the project folder, which the container itself names app.
        $path = substr($file->path, strlen(base_path()) + 1);
        $isModel = self::regexMatch(self::MODEL_FILE, $path) === 1;
        $isRecord = str_contains($file->path, self::COMMAND_RECORDS);

        if (! $isModel || $isRecord || self::regexMatch(self::COMMAND_IMPORT, $file->code) !== 1) {
            return [];
        }

        return [
            "{$path}\timports from the bus or a Commands namespace",
        ];
    }

    #[Override]
    public function message(): string
    {
        return 'A model never imports from the bus or a Commands namespace.';
    }

    // ----------[ Tests ]----------

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('a model outside a models folder is not judged', ['tests/Fixtures/ModelCommandBoundaryValidator/KeepsAway.php'], []),
                ];
            }
        };
    }
}
