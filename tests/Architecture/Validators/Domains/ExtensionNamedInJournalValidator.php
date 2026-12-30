<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\DomainFolder;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The journal never knows an extension by name: no class of an extension, and no namespace, table, route,
 * text or package of the example extensions under tests/Fixtures/Packages.
 *
 * @extends CodeValidator<string>
 */
final readonly class ExtensionNamedInJournalValidator extends CodeValidator
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);
        $faults = [];
        $examples = self::exampleNames();

        $written = [
            ...NodeIndex::findInstanceOf($file->statements, Name::class),
            ...NodeIndex::findInstanceOf($file->statements, String_::class),
        ];

        foreach ($written as $node) {
            $text = $node instanceof String_ ? $node->value : $node->toString();

            $isNamed = DomainFolder::isInExtension($text)
                || array_any($examples, static fn (string $name): bool => str_contains($text, $name));

            if ($isNamed) {
                $faults[] = "{$relative}:{$node->getStartLine()}\t{$text} names an extension";
            }
        }

        return array_values(array_unique($faults));
    }

    /**
     * The ways the example extensions are written: their package folder in kebab, snake and studly case.
     *
     * @return list<string>
     */
    private static function exampleNames(): array
    {
        $names = [];

        foreach (ParsedFile::filesMatching(base_path('tests/Fixtures/Packages/*')) as $folder) {
            $key = basename($folder);

            array_push($names, $key, Str::snake(Str::studly($key)), Str::studly($key));
        }

        return $names;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'The journal never knows an extension by name: ask for what it needs through a contract the extension fills in.';
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                        'code that asks every extension through a contract is left alone',
                        ['tests/Fixtures/ExtensionNamedInJournal/Good'],
                        [],
                    ),
                    new FixtureCase(
                        'a class and a table of an extension named in the journal are found',
                        ['tests/Fixtures/ExtensionNamedInJournal/Bad'],
                        [
                            "tests/Fixtures/ExtensionNamedInJournal/Bad/Names.php:7\tAcme\\TestLibrary\\Shelves\\ShelvesDomain names an extension",
                            "tests/Fixtures/ExtensionNamedInJournal/Bad/Names.php:13\tAcme\\TestLibrary\\Shelves\\ShelvesDomain names an extension",
                            "tests/Fixtures/ExtensionNamedInJournal/Bad/Names.php:18\ttest_library_loans names an extension",
                        ],
                    ),
                ];
            }
        };
    }
}
