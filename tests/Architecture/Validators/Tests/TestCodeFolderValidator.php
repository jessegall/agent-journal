<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Namespace_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Code of the app or a domain that names a class of the tests or of the test library: what only tests use stands in a
 * tests folder. Each fault is "line<TAB>PHPUnit\Framework\Assert".
 *
 * @extends CodeValidator<string>
 */
final readonly class TestCodeFolderValidator extends CodeValidator
{
    /**
     * The namespaces only tests use.
     *
     * @var list<string>
     */
    private const array TEST_NAMESPACES = ['Tests\\', 'PHPUnit\\', 'Illuminate\\Foundation\\Testing\\'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'test-code-folder:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('app'), ...self::domainFolders('src')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Name::class) as $name) {
            if ($name->getAttribute('parent') instanceof Namespace_) {
                continue;
            }

            $named = $name->toString();

            if (array_any(self::TEST_NAMESPACES, str_starts_with($named, ?))) {
                $faults[] = "{$name->getStartLine()}\t{$named}";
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
        return 'Code that only tests use stands in a tests folder, never in the app or a domain. Move it with '
            .'php tools/refactor move-classes <Old> <New> --apply';
    }

    // ----------[ Tests ]----------

    /**
     * A class that asserts with the test library is found.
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
                        'a class of the running code that names the test library is found',
                        ['tests/Fixtures/TestCodePlaces'],
                        ["7\tPHPUnit\\Framework\\Assert", "19\tPHPUnit\\Framework\\Assert"],
                    ),
                ];
            }
        };
    }
}
