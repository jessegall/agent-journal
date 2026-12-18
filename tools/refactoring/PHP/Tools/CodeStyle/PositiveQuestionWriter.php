<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Illuminate\Support\Str;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\NegativeQuestion;
use Tests\Architecture\Support\NegativeQuestionReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes the negative questions PositiveQuestionValidator finds: a private method whose whole body is ! X takes its
 * positive name and returns X, and every call of it in the class is turned around, a ! added or taken off. It runs
 * only where the positive name is free; what it leaves (a public method, a negation through an Option, a name taken, a
 * method handed on as a callable or called on another object) it lists. Run as
 * php tools/refactor positive-questions [--apply].
 */
final class PositiveQuestionWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a method.
     */
    private const array MENTIONS = [
        'return !',
    ];

    /**
     * The start of a doc comment's summary that the tool writes anew from the positive name.
     */
    private const string WHETHER = 'Whether ';

    /**
     * The receivers by which a class calls its own static method.
     */
    private const array PROJECT_CLASSES = [
        'self',
        'static',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeQuestions(...),
        ];
    }

    /**
     * Turns every negative question of every class around, or lists why it stays.
     */
    private function writeQuestions(CodebaseTree $tree): void
    {
        $families = new TypeFamilyIndex($tree);

        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (NegativeQuestionReader::questionsOf($class) as $question) {
                    self::writeQuestion($tree, $families, $file, $class, $question);
                }
            }
        }
    }

    /**
     * Renames the method to its positive name, takes the ! off its body and turns each call around; or lists why not.
     */
    private static function writeQuestion(
        CodebaseTree $tree,
        TypeFamilyIndex $families,
        TreeFile $file,
        Class_ $class,
        NegativeQuestion $question,
    ): void {
        $method = $question->method;
        $name = $method->name->toString();
        $calls = self::callsOf($class, $name);
        $refusal = self::refusalOf($tree, $families, $class, $question) ?? self::callRefusalOf($class, $name, $calls);
        $negated = $question->negated;

        if ($refusal !== null || $negated === null) {
            fwrite(STDERR, "by hand: {$file->path}:{$method->getStartLine()}: {$class->name}::{$name} {$refusal}\n");

            return;
        }

        $negation = $negated->getAttribute('parent');

        $method->name = new Identifier($question->positiveName);

        $file->replace($negation, $negated);

        self::writeSummary($method, $question->positiveName);

        foreach ($calls as $call) {
            self::turnAround($file, $call, $question->positiveName);
        }

        $file->markChanged();
    }

    /**
     * Why the method itself cannot be turned around; none when it can.
     */
    private static function refusalOf(
        CodebaseTree $tree,
        TypeFamilyIndex $families,
        Class_ $class,
        NegativeQuestion $question,
    ): string|null {
        $positiveName = $question->positiveName;

        return match (true) {
            ! $question->method->isPrivate() => 'is not private: ask its callers to negate '.$positiveName,
            $question->negated === null => 'negates through an Option: turn the Option around to ask '.$positiveName,
            $class->getMethod($positiveName) !== null => "stands beside {$positiveName}: call that one and negate it",
            default => self::familyRefusalOf($tree, $families, $class, $positiveName),
        };
    }

    /**
     * Why a type above the class keeps the positive name from being used; none when no type above has it.
     */
    private static function familyRefusalOf(CodebaseTree $tree, TypeFamilyIndex $families, Class_ $class, string $positiveName): string|null
    {
        foreach ($families->ancestorsOfDeclaration($class) as $ancestor) {
            $declaration = $tree->classDeclaration($ancestor);

            if ($declaration === null) {
                return "may meet {$positiveName} in {$ancestor}, which lies outside the project";
            }

            if ($declaration->getMethod($positiveName) !== null) {
                return "meets {$positiveName} of {$ancestor}";
            }
        }

        return null;
    }

    /**
     * Why a use of the method in the class cannot be turned around; none when every use is a plain call on the
     * object itself.
     *
     * @param  Class_  $class
     * @param  string  $name
     * @param  list<MethodCall|NullsafeMethodCall|StaticCall>  $calls
     * @return string|null
     */
    private static function callRefusalOf(Class_ $class, string $name, array $calls): string|null
    {
        foreach ($calls as $call) {
            if ($call->isPartialFunctionApplication()) {
                return 'is handed on as a callable at line '.$call->getStartLine();
            }

            if (! self::isCallOnItself($call)) {
                return 'is called on another object at line '.$call->getStartLine();
            }
        }

        $isNamedInText = TreeFile::findIn($class, static fn (Node $node): bool => $node instanceof String_ && $node->value === $name) !== [];

        if ($isNamedInText) {
            return 'is named in a text, which may call it';
        }

        return null;
    }

    /**
     * Every call of the method in the class, on any receiver.
     *
     * @param  Class_  $class
     * @param  string  $name
     * @return list<MethodCall|NullsafeMethodCall|StaticCall>
     */
    private static function callsOf(Class_ $class, string $name): array
    {
        $lowerName = strtolower($name);
        $calls = [];

        foreach (new NodeFinder()->findInstanceOf($class, Expr::class) as $expression) {
            if (self::isCallOf($expression, $lowerName)) {
                $calls[] = $expression;
            }
        }

        return $calls;
    }

    /**
     * Whether the node calls a method of that lowercase name.
     *
     * @param  Node  $node
     * @param  string  $lowerName
     * @return bool
     *
     * @phpstan-assert-if-true MethodCall|NullsafeMethodCall|StaticCall $node
     */
    private static function isCallOf(Node $node, string $lowerName): bool
    {
        $isCall = $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall;

        return $isCall && $node->name instanceof Identifier && $node->name->toLowerString() === $lowerName;
    }

    /**
     * Whether the call is made on the object or the class itself.
     */
    private static function isCallOnItself(MethodCall|NullsafeMethodCall|StaticCall $call): bool
    {
        if ($call instanceof StaticCall) {
            return $call->class instanceof Name && in_array($call->class->toLowerString(), self::PROJECT_CLASSES, true);
        }

        return $call->var instanceof Variable && $call->var->name === 'this';
    }

    /**
     * Names the call after the positive question and turns its answer around: a ! before it goes, or one is put there.
     */
    private static function turnAround(TreeFile $file, MethodCall|NullsafeMethodCall|StaticCall $call, string $positiveName): void
    {
        $call->name = new Identifier($positiveName);

        $parent = $call->getAttribute('parent');

        if ($parent instanceof BooleanNot) {
            $file->replace($parent, $call);

            return;
        }

        $file->replace($call, new BooleanNot($call));
    }

    /**
     * Writes the summary of the method's doc comment anew from its positive name, when it is a Whether sentence.
     */
    private static function writeSummary(ClassMethod $method, string $positiveName): void
    {
        $comment = $method->getDocComment();
        $lines = $comment === null ? [] : explode("\n", $comment->getText());
        $end = 1;

        while (isset($lines[$end]) && self::isSummaryLine($lines[$end])) {
            $end++;
        }

        if ($end === 1) {
            return;
        }

        $summary = ltrim(ltrim($lines[1]), '* ');

        if (! str_starts_with($summary, self::WHETHER)) {
            return;
        }

        $indent = strstr($lines[1], '*', true);
        $words = Str::snake($positiveName, ' ');

        array_splice($lines, 1, $end - 1, ["{$indent}* Whether it {$words}."]);

        $method->setDocComment(new Doc(implode("\n", $lines)));
    }

    /**
     * Whether the doc comment's line belongs to its summary: not empty, no tag and not its end.
     */
    private static function isSummaryLine(string $line): bool
    {
        $text = trim($line);

        return $text !== '*' && ! str_starts_with($text, '* @') && ! str_starts_with($text, '*/');
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a private negative question takes its positive name and its calls are turned around; a public one, a taken name, a callable and a call on another object stay',
                        new PositiveQuestionWriter(),
                        [
                            'tests/Fixtures/RefactorTools/PositiveQuestions/Lamp.php',
                        ],
                    ),
                ];
            }
        };
    }
}
