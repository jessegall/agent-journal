<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\ParameterTagWriter;

/**
 * A method whose doc comment carries tags, such as @return or @template, but names a parameter with no @param line;
 * a method marked #[Override] is left out. Each fault is "line<TAB>Class::method $parameter".
 *
 * @extends CodeValidator<string>
 */
final readonly class ParameterTagValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'parameter-tag:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            $typeName = $type->name === null ? 'class@anonymous' : $type->name->toString();

            foreach ($type->getMethods() as $method) {
                foreach (self::untaggedParameters($method) as $parameter) {
                    $faults[] = "{$method->getStartLine()}\t{$typeName}::{$method->name->toString()} \${$parameter}";
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A doc comment with tags names every parameter of its method: add its @param lines. Add them all with '
            .'php tools/refactor parameter-tags --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ParameterTagWriter();
    }

    /**
     * The names of the method's parameters its tagged doc comment names with no @param line, in their order.
     *
     * @param  ClassMethod  $method
     * @return list<string>
     */
    public static function untaggedParameters(ClassMethod $method): array
    {
        $comment = $method->getDocComment()?->getText() ?? '';
        $hasTags = self::regexMatch('/^\s*\*\s*@\w/m', $comment) === 1;

        if (! $hasTags || str_contains($comment, '{@inheritDoc}') || self::fillsContract($method)) {
            return [];
        }

        $names = array_map(self::nameOf(...), $method->params);

        return array_values(array_filter($names, static fn (string $name): bool => ! self::isTagged($comment, $name)));
    }

    /**
     * The parameter's name without its $.
     */
    public static function nameOf(Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    /**
     * Whether the method is marked #[Override]: it fills in a contract whose own doc comment names its parameters.
     */
    private static function fillsContract(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Override') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the doc comment has a @param line for the parameter.
     */
    private static function isTagged(string $comment, string $name): bool
    {
        return self::regexMatch('/@param\s[^\n]*\$'.self::regexQuote($name, '/').'\b/', $comment) === 1;
    }

    // ----------[ Tests ]----------

    /**
     * Every doc comment with tags names every parameter of its method.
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
                        'a tagged doc comment that leaves parameters out is found; an untagged, inherited or complete one is not',
                        [
                            'tests/Fixtures/ParameterTags',
                        ],
                        [
                            "18\tCrate::pack \$label",
                            "18\tCrate::pack \$isFragile",
                            "28\tCrate::label \$prefix",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
