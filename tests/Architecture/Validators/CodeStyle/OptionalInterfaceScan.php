<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/** @extends CodeValidator<int> */
final readonly class OptionalInterfaceScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'optional-interface-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $printer = new Standard();
        $findings = [];

        foreach (NodeIndex::find($file->statements, self::isConditional(...)) as $node) {
            if (($node instanceof Expr\Ternary || $node instanceof Stmt\If_) && self::hasDefault($node, $printer)) {
                $findings[] = $node->getStartLine();
            }
        }

        return $findings;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isConditional(Node $node): bool
    {
        return $node instanceof Expr\Ternary || $node instanceof Stmt\If_;
    }

    /**
     * @param  Expr\Ternary|Stmt\If_  $node
     * @param  Standard  $printer
     * @return bool
     */
    private static function hasDefault(Expr\Ternary|Stmt\If_ $node, Standard $printer): bool
    {
        $condition = $node->cond;
        $validation = $condition instanceof Expr\BooleanNot ? $condition->expr : $condition;

        if (! $validation instanceof Expr\Instanceof_ || ! $validation->class instanceof Name) {
            return false;
        }

        $type = $validation->class->toString();

        if (! ParsedFile::isLoadable($type) || ! ParsedFile::reflectionOf($type)->isInterface()) {
            return false;
        }

        [$yes, $no] = self::branches($node, $printer);

        [$call, $default] = $condition instanceof Expr\BooleanNot ? [
            $no,
            $yes,
        ] : [
            $yes,
            $no,
        ];

        return self::isDefault($default) && $call instanceof Expr\MethodCall && ! $call->isPartialFunctionApplication()
            && $printer->prettyPrintExpr($validation->expr) === $printer->prettyPrintExpr($call->var);
    }

    /** @return array{Expr|null, Expr|null} */
    private static function branches(Expr\Ternary|Stmt\If_ $node, Standard $printer): array
    {
        if ($node instanceof Expr\Ternary) {
            return [
                $node->if,
                $node->else,
            ];
        }

        if ($node->elseifs !== [] || count($node->stmts) !== 1) {
            return [
                null,
                null,
            ];
        }

        $yes = $node->stmts[0];
        $no = $node->else === null ? self::nextStatement($node) : ($node->else->stmts[0] ?? null);

        if ($yes instanceof Stmt\Return_ && $no instanceof Stmt\Return_) {
            return [
                $yes->expr,
                $no->expr,
            ];
        }

        if ($node->else !== null && count($node->else->stmts) === 1
            && $yes instanceof Stmt\Expression && $no instanceof Stmt\Expression
            && $yes->expr instanceof Expr\Assign && $no->expr instanceof Expr\Assign
            && $printer->prettyPrintExpr($yes->expr->var) === $printer->prettyPrintExpr($no->expr->var)) {
            return [
                $yes->expr->expr,
                $no->expr->expr,
            ];
        }

        return [
            null,
            null,
        ];
    }

    /**
     * @param  Stmt\If_  $node
     * @return Node|null
     */
    private static function nextStatement(Stmt\If_ $node): Node|null
    {
        $parent = $node->getAttribute('parent');

        if (! $parent instanceof Node) {
            return null;
        }

        foreach ($parent->getSubNodeNames() as $name) {
            $children = $parent->{$name};

            if (! is_array($children)) {
                continue;
            }

            $position = array_search($node, $children, true);

            if (is_int($position)) {
                return $children[$position + 1] ?? null;
            }
        }

        return null;
    }

    /**
     * @param  Expr|null  $value
     * @return bool
     */
    private static function isDefault(Expr|null $value = null): bool
    {
        return match (true) {
            $value instanceof Expr\Array_ => $value->items === [],
            $value instanceof Expr\ConstFetch => in_array($value->name->toLowerString(), ['null', 'false'], true),
            $value instanceof Scalar\String_ => $value->value === '',
            $value instanceof Scalar\Int_ => $value->value === 0,
            default => false,
        };
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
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
                    new FixtureCase('defaults for the checked receiver are found', ['tests/Fixtures/OptionalInterfaces/Provider.php'], [
                        12,
                        17,
                        26,
                    ]),
                ];
            }

            public function test_defaults_for_the_checked_receiver_are_found(): void
            {
                $path = base_path('tests/Fixtures/OptionalInterfaces/Provider.php');

                $this->assertSame([12, 17, 26], CodeValidatorRegistry::findings(OptionalInterfaceScan::class, [$path]));
            }

            public function test_callers_use_decorators_for_optional_interfaces(): void
            {
                $folders = [
                    app_path(),
                    ...DomainFileReader::domainCode(),
                ];

                $findings = [];

                foreach (CodeValidatorRegistry::findingsInFolders(OptionalInterfaceScan::class, $folders) as $path => $lines) {
                    foreach ($lines as $line) {
                        $findings[] = "{$path}:{$line}";
                    }
                }

                $this->assertNoResults($findings);
            }
        };
    }
}
