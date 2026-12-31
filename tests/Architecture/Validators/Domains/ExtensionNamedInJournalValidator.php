<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\DomainFolder;
use ArrayObject;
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
     * The characters a part of a class name or namespace is made of; no other text names a class.
     */
    private const string NAME_CHARACTERS = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789_';

    /**
     * The ways the example extensions are written: their package folder in kebab, snake and studly case.
     *
     * @var list<string>
     */
    private array $exampleNames;

    /**
     * Whether a class under each start of a name stands in an extension, asked once a run.
     *
     * @var ArrayObject<string, bool>
     */
    private ArrayObject $rootsFound;

    /**
     * @param  list<string>  $exampleFolders  the package folder of each example extension
     */
    public function __construct(array $exampleFolders)
    {
        $names = [];

        foreach ($exampleFolders as $folder) {
            $key = basename($folder);

            array_push($names, $key, Str::snake(Str::studly($key)), Str::studly($key));
        }

        $this->exampleNames = array_values(array_unique($names));
        $this->rootsFound = new ArrayObject();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return self::class.':'.implode(',', $this->exampleNames);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);
        $faults = [];
        $named = [];

        $written = [
            ...NodeIndex::findInstanceOf($file->statements, Name::class),
            ...NodeIndex::findInstanceOf($file->statements, String_::class),
        ];

        foreach ($written as $node) {
            $text = $node instanceof String_ ? $node->value : $node->toString();

            if ($named[$text] ??= $this->namesExtension($text)) {
                $faults[] = "{$relative}:{$node->getStartLine()}\t{$text} names an extension";
            }
        }

        return array_values(array_unique($faults));
    }

    /**
     * Whether the text is a class or namespace of an extension, or writes the name of an example one.
     */
    private function namesExtension(string $text): bool
    {
        return $this->standsInExtension($text)
            || array_any($this->exampleNames, static fn (string $name): bool => str_contains($text, $name));
    }

    /**
     * Whether the text stands in an extension of several domains, which its first two parts alone decide.
     */
    private function standsInExtension(string $text): bool
    {
        $segments = explode('\\', trim($text, '\\'), 3);

        // A text that does not start as a namespace, such as a sentence, is no class, so nothing is loaded for it.
        if ($segments[0] === '' || strspn($segments[0], self::NAME_CHARACTERS) !== strlen($segments[0])) {
            return false;
        }

        $start = implode('\\', array_slice($segments, 0, 2));

        return $this->rootsFound[$start] ??= DomainFolder::isInExtension($start);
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
