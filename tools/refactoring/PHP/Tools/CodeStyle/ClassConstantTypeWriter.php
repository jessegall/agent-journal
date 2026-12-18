<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\UnaryMinus;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassConst;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what UntypedConstantScan finds where it can: a class constant whose value is one literal declares that
 * literal's type; any other untyped constant is left for a hand fix.
 */
final class ClassConstantTypeWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->typeConstants(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function typeConstants(CodebaseTree $tree): void
    {
        foreach ($tree->files('const ') as $file) {
            foreach (self::untypedIn($file->statements) as [$constant, $type]) {
                $constant->type = new Identifier($type);

                $file->markChanged();
            }
        }
    }

    /**
     * Each untyped class constant of one literal value, with the type of that literal.
     *
     * @param  list<Stmt>  $statements
     * @return list<array{ClassConst, string}>
     */
    private static function untypedIn(array $statements): array
    {
        $untyped = [];

        foreach (NodeIndex::findInstanceOf($statements, ClassConst::class) as $constant) {
            $type = $constant->type === null && count($constant->consts) === 1 ? self::literalTypeOf($constant->consts[0]->value) : null;

            if ($type !== null) {
                $untyped[] = [
                    $constant,
                    $type,
                ];
            }
        }

        return $untyped;
    }

    /**
     * The type of a literal value; none for anything else.
     */
    private static function literalTypeOf(Expr $value): string|null
    {
        $plain = $value instanceof UnaryMinus ? $value->expr : $value;

        $isBool = $plain instanceof ConstFetch && in_array(strtolower($plain->name->toString()), [
            'true',
            'false',
        ], true);

        return match (true) {
            $plain instanceof Scalar\String_, $plain instanceof Scalar\InterpolatedString && self::isHeredoc($plain) => 'string',
            $plain instanceof Scalar\Int_ => 'int',
            $plain instanceof Scalar\Float_ => 'float',
            $isBool => 'bool',
            $value instanceof Array_ => 'array',
            default => null,
        };
    }

    /**
     * Whether the string is a heredoc whose parts are all plain text.
     */
    private static function isHeredoc(Scalar\InterpolatedString $string): bool
    {
        return array_filter($string->parts, static fn (object $piece): bool => ! $piece instanceof InterpolatedStringPart) === [];
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: each untyped constant of one literal declares its type.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'each untyped constant of one literal declares its type',
                        new ClassConstantTypeWriter(),
                        [
                            'tests/Fixtures/RefactorTools/TypedClassConstants/Limits.php',
                        ],
                    ),
                ];
            }
        };
    }
}
