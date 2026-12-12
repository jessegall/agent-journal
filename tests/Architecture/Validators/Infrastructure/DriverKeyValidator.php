<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DriverKeyReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\DriverClassWriter;

/**
 * Code names a driver by its class: a driver's key is written only in its own key() method, never as a string or a
 * piece of one elsewhere. Each fault is "path:line<TAB>the key or piece".
 *
 * @phpstan-type Fact array{0: 'key', 1: string}|array{0: 'string', 1: string, 2: string}
 *
 * @extends ArchitectureValidator<Fact>
 */
final readonly class DriverKeyValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'driver-key:1';
    }

    public function paths(): array
    {
        return [...parent::paths(), base_path('tests'), base_path('engine-tests'), ...self::domainFolders('tests')];
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/DriverKeyReader.php')];
    }

    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');

        if (str_starts_with($relative, 'tests/Architecture/')) {
            return [];
        }

        $keys = array_keys(DriverKeyReader::declaredIn($file->statements));
        $facts = array_map(static fn (string $key): array => ['key', $key], $keys);

        foreach (DriverKeyReader::stringsIn($file->statements) as $string) {
            $facts[] = self::stringFact($string, $relative);
        }

        return $facts;
    }

    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $keys = [];
        $faults = [];

        foreach ($all as $fact) {
            if ($fact[0] === 'key') {
                $keys[] = $fact[1];
            }
        }

        foreach ($all as $fact) {
            if ($fact[0] === 'string' && DriverKeyReader::isKeyPiece($fact[2], $keys)) {
                $faults[] = "{$fact[1]}\t{$fact[2]}";
            }
        }

        sort($faults);

        return $faults;
    }

    public function message(): string
    {
        return 'Name a driver by its class (StreamJsonDriver::class), or ask it its key (StreamJsonDriver::key()); only '
            .'its own key() method writes the key. Move them with php tools/refactor driver-classes --apply';
    }

    public function fixingTool(): RefactorTool
    {
        return new DriverClassWriter();
    }

    /**
     * The fact of one string: where it stands and what it says.
     *
     * @return array{0: 'string', 1: string, 2: string}
     */
    private static function stringFact(String_ $string, string $relative): array
    {
        return ['string', "{$relative}:{$string->getStartLine()}", $string->value];
    }

    // ----------[ Tests ]----------

    /**
     * A written key and a piece a key is built from are found; a sentence that mentions one and the key() method are not.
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
                return [
                    new FixtureCase(
                        'a written key and a built piece are found, a sentence and the key method are not',
                        ['tests/Fixtures/DriverKeys'],
                        [
                            "tests/Fixtures/DriverKeys/Caller.php:11\tdemo.stream",
                            "tests/Fixtures/DriverKeys/Caller.php:16\t.stream",
                        ],
                        leftAfterTool: ["tests/Fixtures/DriverKeys/Caller.php:17\t.stream"],
                    ),
                ];
            }
        };
    }
}
