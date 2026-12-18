<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Engine\Options\ClearableOption;
use Override;
use PhpParser\Node\Name;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * ClearableOption named outside a model: only a model's column gives one and clears it, so nothing else names it.
 * The Option classes and the cast that makes it are left. Each fault is "line".
 *
 * @extends CodeValidator<string>
 */
final readonly class ClearableOptionValidator extends CodeValidator
{
    /**
     * The folders and files whose code makes or clears a ClearableOption: the Option classes, their cast and the trait
     * every model uses.
     */
    private const array MAKERS = [
        'app/Engine/Options/',
        'app/Casts/',
        'app/Engine/Domains/Concerns/ClearsOptions.php',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'clearable-options:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);

        if (ModelClassReader::in($file) !== [] || self::isOptionClass($relative)) {
            return [];
        }

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Name::class) as $name) {
            $isUse = $name->getAttribute('parent') instanceof UseItem;

            if (! $isUse && $name->toString() === ClearableOption::class) {
                $faults[] = (string) $name->getStartLine();
            }
        }

        return array_values(array_unique($faults));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Only a model names ClearableOption and clears a column; everything else reads it as an Option.';
    }

    /**
     * Whether the file is one of the classes that make a ClearableOption.
     */
    private static function isOptionClass(string $relative): bool
    {
        foreach (self::MAKERS as $folder) {
            if (str_starts_with($relative, $folder)) {
                return true;
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
     */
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
                    new FixtureCase(
                        'ClearableOption named outside a model is found',
                        [
                            'tests/Fixtures/ClearableOptions',
                        ],
                        [
                            '17',
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
