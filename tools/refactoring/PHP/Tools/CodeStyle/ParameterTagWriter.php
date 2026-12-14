<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\ParameterTagValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentedType;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ParameterTagValidator finds: adds an @param line, written from the parameter's declared type, for each
 * parameter a tagged doc comment leaves out, in the parameters' order. Takes no arguments.
 */
final class ParameterTagWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->addParameterTags(...),
        ];
    }

    /**
     * Adds the missing @param lines across the tree.
     */
    private function addParameterTags(CodebaseTree $tree): void
    {
        foreach ($tree->files(['@']) as $file) {
            foreach ($file->nodesOf(ClassMethod::class) as $method) {
                if (ParameterTagValidator::untaggedParameters($method) !== []) {
                    $this->addParameterTagsTo($file, $method);
                }
            }
        }
    }

    /**
     * Puts a line for each parameter the method's doc comment leaves out into it.
     */
    private function addParameterTagsTo(TreeFile $file, ClassMethod $method): void
    {
        $comment = $method->getDocComment();

        if ($comment === null) {
            return;
        }

        $lines = explode("\n", $comment->getText());
        $indent = self::indentOf($lines[count($lines) - 1]);
        $previous = null;

        foreach ($method->params as $parameter) {
            $name = ParameterTagValidator::nameOf($parameter);

            if (self::tagLineOf($lines, $name) === null) {
                $position = self::positionFor($lines, $previous, $method);
                $line = self::lineOf($file, $parameter, $indent);

                array_splice($lines, $position, 0, [$line]);
            }

            $previous = $name;
        }

        $method->setDocComment(new Doc(implode("\n", $lines)));

        $file->markChanged();
    }

    /**
     * Where a parameter's line goes: after the line of the parameter before it, or before the first @param of the
     * ones after it, or else before the first tag that is no @template, or before the closing line.
     *
     * @param  list<string>  $lines
     * @param  string|null  $previous
     * @param  ClassMethod  $method
     * @return int
     */
    private static function positionFor(array $lines, string|null $previous, ClassMethod $method): int
    {
        $previousLine = $previous === null ? null : self::tagLineOf($lines, $previous);

        if ($previousLine !== null) {
            return self::endOfTag($lines, $previousLine) + 1;
        }

        foreach ($lines as $index => $line) {
            if (preg_match('/^\s*\*\s*@param\b/', $line) === 1) {
                return $index;
            }
        }

        foreach ($lines as $index => $line) {
            if (preg_match('/^\s*\*\s*@(?!template)\w/', $line) === 1) {
                return $index;
            }
        }

        return count($lines) - 1;
    }

    /**
     * The index of the @param line of the parameter, or null when there is none.
     *
     * @param  list<string>  $lines
     * @param  string  $name
     * @return int|null
     */
    private static function tagLineOf(array $lines, string $name): int|null
    {
        $pattern = '/^\s*\*\s*@param\s[^\n]*\$'.preg_quote($name, '/').'\b/';

        foreach ($lines as $index => $line) {
            if (preg_match($pattern, $line) === 1) {
                return $index;
            }
        }

        return null;
    }

    /**
     * The index of the last line of the tag that starts at the index: the lines after it that start no tag of their own.
     *
     * @param  list<string>  $lines
     * @param  int  $start
     * @return int
     */
    private static function endOfTag(array $lines, int $start): int
    {
        $end = $start;

        while (isset($lines[$end + 1]) && preg_match('/^\s*\*\s+[^@\s\/]/', $lines[$end + 1]) === 1) {
            $end++;
        }

        return $end;
    }

    /**
     * The @param line of the parameter, with its declared type, or mixed when it declares none.
     */
    private static function lineOf(TreeFile $file, Param $parameter, string $indent): string
    {
        $type = $parameter->type === null ? 'mixed' : DocumentedType::of($file, $parameter->type);
        $spread = $parameter->variadic ? '...' : '';
        $name = ParameterTagValidator::nameOf($parameter);

        return "{$indent}* @param  {$type}  {$spread}\${$name}";
    }

    /**
     * The spaces before the closing line's star.
     */
    private static function indentOf(string $closingLine): string
    {
        return substr($closingLine, 0, strspn($closingLine, ' '));
    }

    // ----------[ Tests ]----------

    /**
     * A tagged doc comment gets a line for each parameter it leaves out, in the parameters' order.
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
                        'Each parameter a tagged doc comment leaves out gets its line from its type, in order.',
                        new ParameterTagWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ParameterTags/Crate.php',
                        ],
                    ),
                ];
            }
        };
    }
}
