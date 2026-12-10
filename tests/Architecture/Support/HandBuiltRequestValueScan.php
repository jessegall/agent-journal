<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * What a form request does by hand that DataFormRequest and the value's attributes do: a value made outside
 * DataFormRequest (new X, X::from, X::validateAndCreate, with the class's full name), and input shaped before the value
 * reads it (prepareForValidation, merge), which a cast, a transformer or a mapped name does.
 *
 * @extends ArchitectureValidator<array{line: int, class: string, fault: string}>
 */
final readonly class HandBuiltRequestValueScan extends ArchitectureValidator
{
    private const string BASE = 'DataFormRequest';

    private const array VALUE_MAKERS = ['from', 'validateAndCreate'];

    public function key(): string
    {
        return 'hand-built-request-value-4';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Namespace_::class) as $namespace) {
            $imports = self::importsOf($namespace);
            $prefix = $namespace->name?->toString() ?? '';

            foreach (NodeIndex::findInstanceOf($namespace->stmts, Class_::class) as $class) {
                if (! self::isRequest($class) || $class->name?->toString() === self::BASE) {
                    continue;
                }

                $isDataFormRequest = $class->extends?->getLast() === self::BASE;
                /** @var list<New_|StaticCall> $made */
                $made = $isDataFormRequest ? [] : NodeIndex::find($class->stmts, self::makesValue(...));

                foreach ($made as $value) {
                    $full = self::fullNameOf($value->class, $imports, $prefix);
                    $results[] = ['line' => $value->getStartLine(), 'class' => $full, 'fault' => 'made by hand: extend DataFormRequest'];
                }

                foreach (NodeIndex::find($class->stmts, self::shapesInput(...)) as $shaping) {
                    $results[] = ['line' => $shaping->getStartLine(), 'class' => '', 'fault' => 'input shaped by hand: use a cast, a transformer or a mapped name'];
                }
            }
        }

        return $results;
    }

    private static function isRequest(Class_ $class): bool
    {
        return $class->extends instanceof Node\Name && str_ends_with($class->extends->getLast(), 'Request');
    }

    /**
     * A new X(...) with arguments, or an X::from(...) or X::validateAndCreate(...) of any kind.
     */
    private static function makesValue(Node $node): bool
    {
        if ($node instanceof New_) {
            return $node->class instanceof Node\Name && $node->getArgs() !== [];
        }

        $isBuilder = $node instanceof StaticCall && $node->name instanceof Node\Identifier;

        return $isBuilder && in_array($node->name->toString(), self::VALUE_MAKERS, true);
    }

    /**
     * A prepareForValidation() declared, or a merge() of the request's own input.
     */
    private static function shapesInput(Node $node): bool
    {
        $isPreparation = $node instanceof ClassMethod && $node->name->toString() === 'prepareForValidation';
        $isMerge = $node instanceof MethodCall && $node->name instanceof Node\Identifier && $node->name->toString() === 'merge'
            && $node->var instanceof Node\Expr\Variable && $node->var->name === 'this';

        return $isPreparation || $isMerge;
    }

    /**
     * @param  array<string, string>  $imports
     */
    private static function fullNameOf(Node $class, array $imports, string $prefix): string
    {
        $name = $class instanceof Node\Name ? $class->toString() : '';
        $isFullName = $class instanceof Node\Name\FullyQualified || str_contains($name, '\\');

        return $isFullName ? $name : $imports[$name] ?? "{$prefix}\\{$name}";
    }

    /**
     * @return array<string, string> short name => full name
     */
    private static function importsOf(Namespace_ $namespace): array
    {
        $imports = [];

        foreach (NodeIndex::findInstanceOf($namespace->stmts, Use_::class) as $use) {
            foreach ($use->uses as $imported) {
                $imports[$imported->getAlias()->toString()] = $imported->name->toString();
            }
        }

        return $imports;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a value made by hand and input shaped by hand are listed and a data form request is not', ['tests/Fixtures/HandBuiltRequestValues', 'tests/Fixtures/HandBuiltRequestValues/ShapedStartRequest.php', 'tests/Fixtures/HandBuiltRequestValues/StartRequest.php'], [['line' => 17, 'class' => '', 'fault' => 'input shaped by hand: use a cast, a transformer or a mapped name'], ['line' => 19, 'class' => '', 'fault' => 'input shaped by hand: use a cast, a transformer or a mapped name'], ['line' => 21, 'class' => 'App\Agents\Dtos\AgentStart', 'fault' => 'made by hand: extend DataFormRequest'], ['line' => 21, 'class' => 'App\Agents\Dtos\AgentStartConfiguration', 'fault' => 'made by hand: extend DataFormRequest'], ['line' => 31, 'class' => 'App\Agents\Dtos\AgentStart', 'fault' => 'made by hand: extend DataFormRequest']])];
    }
}
