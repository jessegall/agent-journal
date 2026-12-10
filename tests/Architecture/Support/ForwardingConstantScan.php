<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassConst;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The class constants of a file whose value is only another class's constant, each with its line and name.
 *
 * @extends ArchitectureValidator<array{line: int, name: string}>
 */
final readonly class ForwardingConstantScan extends ArchitectureValidator
{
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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('no class constant repeats another class constant', ['tests/Fixtures/ForwardingConstants'], [['line' => 12, 'name' => 'PAGE']]), new FixtureCase('a constant that repeats another class constant is found', ['tests/Fixtures/ForwardingConstants/DemoController.php', 'tests/Fixtures/ForwardingConstants'], [['line' => 12, 'name' => 'PAGE']])];
    }
}
