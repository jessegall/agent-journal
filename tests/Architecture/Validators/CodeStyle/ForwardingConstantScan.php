<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassConst;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The class constants of a file whose value is only another class's constant, each with its line and name.
 *
 * @extends CodeValidator<array{line: int, name: string}>
 */
final readonly class ForwardingConstantScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'forwarding-constant-1';
    }

    /**
     * Every folder of the domains.
     *
     * @return list<string>
     */
    #[Override]
    public function alsoReads(): array
    {
        return [base_path('domain')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassConst::class) as $declaration) {
            foreach ($declaration->consts as $constant) {
                if ($this->isForwarding($constant->value)) {
                    $found[] = [
                        'line' => $declaration->getStartLine(),
                        'name' => $constant->name->toString(),
                    ];
                }
            }
        }

        return $found;
    }

    /**
     * Whether a value is a bare constant of another class, such as ChatPage::COMPONENT.
     */
    private function isForwarding(mixed $value): bool
    {
        if (
            ! $value instanceof ClassConstFetch
            || ! $value->class instanceof Name
            || ! $value->name instanceof Identifier
        ) {
            return false;
        }

        $isSelfReference = in_array($value->class->toLowerString(), ['self', 'static', 'parent'], true);

        return ! $isSelfReference && $value->name->toString() !== 'class';
    }

    // ----------[ Tests ]----------

    /**
     * No class constant only repeats another class's constant: callers name the original.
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
                    new FixtureCase('no class constant repeats another class constant', ['tests/Fixtures/ForwardingConstants'], [[
                        'line' => 12,
                        'name' => 'PAGE',
                    ]]),
                    new FixtureCase('a constant that repeats another class constant is found', [
                        'tests/Fixtures/ForwardingConstants/DemoController.php',
                        'tests/Fixtures/ForwardingConstants',
                    ], [[
                        'line' => 12,
                        'name' => 'PAGE',
                    ]]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Remove each of these constants and let its callers name the constant it repeats:';

            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/ForwardingConstants';

            public function test_no_class_constant_repeats_another_class_constant(): void
            {
                $this->assertNoResults($this->forwardingConstantsIn(['app', 'domain']), self::HOW_TO_FIX);
            }

            public function test_a_constant_that_repeats_another_class_constant_is_found(): void
            {
                $this->assertSame(
                    [$this->findingOf('tests/Fixtures/ForwardingConstants/DemoController.php', 12, 'PAGE')],
                    $this->forwardingConstantsIn([self::FIXTURES]),
                );
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function forwardingConstantsIn(array $folders): array
            {
                $found = [];
                $folderPaths = array_map(base_path(...), $folders);

                foreach (CodeValidatorRegistry::findingsInFolders(
                    ForwardingConstantScan::class,
                    $folderPaths,
                ) as $path => $constants) {
                    $file = substr($path, strlen(base_path()) + 1);

                    foreach ($constants as $constant) {
                        $found[] = $this->findingOf($file, $constant['line'], $constant['name']);
                    }
                }

                sort($found);

                return $found;
            }

            /**
             * @param  string  $file
             * @param  int  $line
             * @param  string  $name
             * @return string
             */
            private function findingOf(string $file, int $line, string $name): string
            {
                return "{$file}:{$line} {$name}";
            }
        };
    }
}
