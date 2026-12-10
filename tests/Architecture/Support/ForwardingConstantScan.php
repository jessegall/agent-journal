<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassConst;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The class constants of a file whose value is only another class's constant, each with its line and name.
 *
 * @extends ArchitectureValidator<array{line: int, name: string}>
 */
final readonly class ForwardingConstantScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'forwarding-constant-1';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassConst::class) as $declaration) {
            foreach ($declaration->consts as $constant) {
                if ($this->isForwarding($constant->value)) {
                    $found[] = ['line' => $declaration->getStartLine(), 'name' => $constant->name->toString()];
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
        if (! $value instanceof ClassConstFetch || ! $value->class instanceof Name || ! $value->name instanceof Identifier) {
            return false;
        }

        $isSelfReference = in_array($value->class->toLowerString(), ['self', 'static', 'parent'], true);

        return ! $isSelfReference && $value->name->toString() !== 'class';
    }

    // ----------[ Tests ]----------

    /**
     * No class constant only repeats another class's constant: callers name the original.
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
                return [new FixtureCase('no class constant repeats another class constant', ['tests/Deprecated/Fixtures/ForwardingConstants'], [['line' => 12, 'name' => 'PAGE']]), new FixtureCase('a constant that repeats another class constant is found', ['tests/Deprecated/Fixtures/ForwardingConstants/DemoController.php', 'tests/Deprecated/Fixtures/ForwardingConstants'], [['line' => 12, 'name' => 'PAGE']])];
            }

            private const string HOW_TO_FIX = 'Remove each of these constants and let its callers name the constant it repeats:';

            private const string FIXTURES = 'tests/Deprecated/Fixtures/ForwardingConstants';

            public function test_no_class_constant_repeats_another_class_constant(): void
            {
                $this->assertNoResults($this->forwardingConstantsIn(['app', 'domain']), self::HOW_TO_FIX);
            }

            public function test_a_constant_that_repeats_another_class_constant_is_found(): void
            {
                $this->assertSame(
                    [$this->findingOf('tests/Deprecated/Fixtures/ForwardingConstants/DemoController.php', 12, 'PAGE')],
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

                foreach (ArchitectureTester::findingsInFolders(ForwardingConstantScan::class, $folderPaths) as $path => $constants) {
                    $file = substr($path, strlen(base_path()) + 1);

                    foreach ($constants as $constant) {
                        $found[] = $this->findingOf($file, $constant['line'], $constant['name']);
                    }
                }

                sort($found);

                return $found;
            }

            private function findingOf(string $file, int $line, string $name): string
            {
                return "{$file}:{$line} {$name}";
            }
        };
    }
}
