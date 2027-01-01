<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Illuminate\Support\Str;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\Node\UnionType;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\StateQuestionReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeTypeReader;
use Tools\Refactoring\PHP\Support\ValueChangeReader;

/**
 * Fixes what StateQuestionValidator finds: each yes-or-no local becomes a private method named after it, taking what
 * the condition reads, with the answers it reads moved first. What it cannot type or name is listed. Run as
 * php tools/refactor state-questions [--apply].
 */
final class StateQuestionWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a local.
     */
    private const array MENTIONS = ['$this'];

    /**
     * The start of a local's name that holds a yes or no.
     */
    private const string ANSWER_NAME = '/^(is|has|can|should|was|does|needs)[A-Z]/';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeQuestions(...)];
    }

    /**
     * Moves every answer of every class into its own method.
     */
    private function writeQuestions(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(ClassLike::class) as $class) {
                foreach ($class->getMethods() as $method) {
                    self::moveQuestionsOf($file, $class, $method);
                }
            }
        }
    }

    /**
     * Moves each answer of the method that still holds at its reads, and lists the others. Which hold is read before
     * any of them moves, as a moved read has no place in the code.
     */
    private static function moveQuestionsOf(TreeFile $file, ClassLike $class, ClassMethod $method): void
    {
        $holding = self::holdingLocalsOf($method);

        foreach (StateQuestionReader::answersIn($method) as [$statement, $assign, $name]) {
            if (isset($holding[$name])) {
                self::moveQuestion($file, $class, $method, $statement, $assign, $name, $holding);

                continue;
            }

            fwrite(STDERR, "by hand: {$file->path}:{$statement->getStartLine()}: \${$name} reads what may change before it is read\n");
        }
    }

    /**
     * The locals of the method named as a question whose one value still holds at every read.
     *
     * @return array<string, true>
     */
    private static function holdingLocalsOf(ClassMethod $method): array
    {
        $holding = [];

        foreach (new NodeFinder()->findInstanceOf($method->stmts ?? [], Assign::class) as $assign) {
            if (! $assign->var instanceof Variable || ! is_string($assign->var->name)) {
                continue;
            }

            $name = $assign->var->name;

            if (preg_match(self::ANSWER_NAME, $name) === 1 && ! ValueChangeReader::mayChange($method, $assign, $name)) {
                $holding[$name] = true;
            }
        }

        return $holding;
    }

    /**
     * Moves one answer into a private method of the class, or lists why it stays.
     *
     * @param  TreeFile  $file
     * @param  ClassLike  $class
     * @param  ClassMethod  $method
     * @param  Expression  $statement
     * @param  Assign  $assign
     * @param  string  $name
     * @param  array<string, true>  $holding
     */
    private static function moveQuestion(
        TreeFile $file,
        ClassLike $class,
        ClassMethod $method,
        Expression $statement,
        Assign $assign,
        string $name,
        array $holding,
    ): void {
        self::moveAnswersRead($file, $class, $method, $assign, $holding);

        $parameters = self::parametersOf($class, $method, $assign);
        $refusal = self::refusalOf($class, $method, $assign, $name, $parameters);

        if ($refusal !== null) {
            fwrite(STDERR, "by hand: {$file->path}:{$statement->getStartLine()}: \${$name} {$refusal}\n");

            return;
        }

        $arguments = array_map(self::argumentOf(...), $parameters);

        foreach (self::readsOf($method, $name) as $read) {
            $file->replace($read, new MethodCall(new Variable('this'), $name, $arguments));
        }

        $parent = $statement->getAttribute('parent');

        $parent->stmts = array_values(array_filter($parent->stmts, static fn (Node $kept): bool => $kept !== $statement));

        $question = new ClassMethod(new Identifier($name), [
            'flags' => Class_::MODIFIER_PRIVATE,
            'params' => array_map(self::copyOf(...), $parameters),
            'returnType' => new Identifier('bool'),
            'stmts' => [new Return_($assign->expr)],
        ]);

        $question->setDocComment(new Doc(self::documentOf($name, $class, $method, $parameters, $assign)));

        $members = [];

        foreach ($class->stmts as $member) {
            $members[] = $member;

            if ($member === $method) {
                $members[] = $question;
            }
        }

        $class->stmts = $members;

        $file->markChanged();
    }

    /**
     * Moves first each other yes-or-no local the condition reads, so the new method calls the method of that answer
     * instead of taking it as a value.
     *
     * @param  TreeFile  $file
     * @param  ClassLike  $class
     * @param  ClassMethod  $method
     * @param  Assign  $assign
     * @param  array<string, true>  $holding
     */
    private static function moveAnswersRead(TreeFile $file, ClassLike $class, ClassMethod $method, Assign $assign, array $holding): void
    {
        foreach (new NodeFinder()->findInstanceOf($assign->expr, Variable::class) as $variable) {
            if (! is_string($variable->name)) {
                continue;
            }

            $local = $variable->name;
            $isAnswer = isset($holding[$local]) && $class->getMethod($local) === null;
            $statement = $isAnswer ? self::onlyAssignmentOf($method, $local) : null;

            if ($statement === null || ! $statement->expr instanceof Assign) {
                continue;
            }

            if (self::isInstanceCall($statement->expr->expr)) {
                self::inlineCall($file, $method, $statement, $statement->expr, $local);

                continue;
            }

            self::moveQuestion($file, $class, $method, $statement, $statement->expr, $local, $holding);
        }
    }

    /**
     * Whether the value is one call of a method of the object itself, which needs no method around it.
     */
    private static function isInstanceCall(Node $value): bool
    {
        $isInstanceCall = $value instanceof MethodCall && $value->var instanceof Variable && $value->var->name === 'this';

        $isSelfCall = $value instanceof Node\Expr\StaticCall && $value->class instanceof Node\Name
            && in_array($value->class->toLowerString(), ['self', 'static'], true);

        return $isInstanceCall || $isSelfCall;
    }

    /**
     * The argument that passes the parameter on under its own name.
     */
    private static function argumentOf(Param $parameter): Arg
    {
        return new Arg(new Variable(RelationApiWriter::parameterName($parameter)));
    }

    /**
     * Puts the call the local holds in place of each read of the local, and takes the assignment out.
     */
    private static function inlineCall(TreeFile $file, ClassMethod $method, Expression $statement, Assign $assign, string $name): void
    {
        foreach (self::readsOf($method, $name) as $read) {
            $file->replace($read, clone $assign->expr);
        }

        $parent = $statement->getAttribute('parent');

        $parent->stmts = array_values(array_filter($parent->stmts, static fn (Node $kept): bool => $kept !== $statement));

        $file->markChanged();
    }

    /**
     * The statement that assigns the local, when the method assigns it once and as a statement of its own.
     */
    private static function onlyAssignmentOf(ClassMethod $method, string $name): Expression|null
    {
        $statements = new NodeFinder()->find($method->stmts ?? [], static fn (Node $node): bool => $node instanceof Expression
            && $node->expr instanceof Assign && $node->expr->var instanceof Variable && $node->expr->var->name === $name);

        $assigned = new NodeFinder()->find($method->stmts ?? [], static fn (Node $node): bool => $node instanceof Assign
            && $node->var instanceof Variable && $node->var->name === $name);

        if (count($statements) === 1 && count($assigned) === 1 && $statements[0] instanceof Expression) {
            return $statements[0];
        }

        return null;
    }

    /**
     * Why the answer stays where it is, or none when it can move.
     *
     * @param  ClassLike  $class
     * @param  ClassMethod  $method
     * @param  Assign  $assign
     * @param  string  $name
     * @param  list<Param>|null  $parameters
     * @return string|null
     */
    private static function refusalOf(ClassLike $class, ClassMethod $method, Assign $assign, string $name, array|null $parameters = null): string|null
    {
        $assigned = new NodeFinder()->find($method->stmts ?? [], static fn (Node $node): bool => $node instanceof Assign
            && $node->var instanceof Variable && $node->var->name === $name);

        $holdsClosure = new NodeFinder()->findFirst($assign->expr, static fn (Node $node): bool => $node instanceof Closure
            || $node instanceof ArrowFunction) !== null;

        return match (true) {
            count($assigned) > 1 => 'is assigned more than once',
            $holdsClosure => 'holds a closure',
            $parameters === null => 'reads a local whose type the method does not declare',
            $class->getMethod($name) !== null => 'names a method the class has',
            default => null,
        };
    }

    /**
     * The method's parameters the condition reads, in their order, then the locals it reads whose one assignment
     * gives their type; none when it reads a local of no known type or a parameter the method changes.
     *
     * @param  ClassLike  $class
     * @param  ClassMethod  $method
     * @param  Assign  $assign
     * @return list<Param>|null
     */
    private static function parametersOf(ClassLike $class, ClassMethod $method, Assign $assign): array|null
    {
        $read = [];

        foreach (new NodeFinder()->findInstanceOf($assign->expr, Variable::class) as $variable) {
            if (is_string($variable->name) && $variable->name !== 'this') {
                $read[$variable->name] = true;
            }
        }

        $parameters = [];

        foreach ($method->params as $parameter) {
            if (! $parameter->var instanceof Variable || ! is_string($parameter->var->name)) {
                continue;
            }

            $parameterName = $parameter->var->name;

            if (isset($read[$parameterName]) && $parameter->type !== null && ! self::isChanged($method, $parameterName)) {
                $parameters[] = $parameter;

                unset($read[$parameterName]);
            }
        }

        foreach (array_keys($read) as $local) {
            $type = $class instanceof Class_ || $class instanceof Trait_ || $class instanceof Enum_
                ? TreeTypeReader::assignedTypeOf((string) $local, $method, $assign, $class)
                : null;

            if ($type === null || str_contains($type, '|') || $type === 'array') {
                return null;
            }

            $parameters[] = new Param(new Variable((string) $local), null, self::typeNodeOf($type));
        }

        return $parameters;
    }

    /**
     * The type of a parameter for the type's name: a built-in type as it is, a class by its full name.
     */
    private static function typeNodeOf(string $type): Identifier|FullyQualified
    {
        if (in_array($type, ['int', 'float', 'string', 'bool'], true)) {
            return new Identifier($type);
        }

        return new FullyQualified($type);
    }

    /**
     * Whether the method assigns the variable anywhere.
     */
    private static function isChanged(ClassMethod $method, string $name): bool
    {
        return new NodeFinder()->findFirst($method->stmts ?? [], static fn (Node $node): bool => $node instanceof Assign
            && $node->var instanceof Variable && $node->var->name === $name) !== null;
    }

    /**
     * Every read of the local in the method, the assignment left out.
     *
     * @param  ClassMethod  $method
     * @param  string  $name
     * @return list<Variable>
     */
    private static function readsOf(ClassMethod $method, string $name): array
    {
        $reads = new NodeFinder()->find($method->stmts ?? [], static fn (Node $node): bool => $node instanceof Variable
            && $node->name === $name && ! $node->getAttribute('parent') instanceof Assign);

        return array_values(array_filter($reads, static fn (Node $read): bool => $read instanceof Variable));
    }

    /**
     * The doc comment of the new method: its sentence, and its tags when a parameter's type is told only by the doc
     * comment of the method it comes from, or the condition proves a type with instanceof, which the tags keep.
     *
     * @param  string  $name
     * @param  ClassLike  $class
     * @param  ClassMethod  $method
     * @param  list<Param>  $parameters
     * @param  Assign  $assign
     * @return string
     */
    private static function documentOf(string $name, ClassLike $class, ClassMethod $method, array $parameters, Assign $assign): string
    {
        $sentence = "/**\n     * ".self::sentenceOf($name);
        $sourceTags = DocumentationComment::parameterTypesOf($method->getDocComment()?->getText() ?? '/** */');
        $asserts = self::assertsOf($class, $assign);
        $parameterNames = array_map(RelationApiWriter::parameterName(...), $parameters);
        $hasDocumentedType = array_any($parameterNames, static fn (string $parameterName): bool => isset($sourceTags[$parameterName]));

        if ($asserts === [] && ! $hasDocumentedType) {
            return $sentence."\n     */";
        }

        $lines = [];

        foreach ($parameters as $parameter) {
            $variable = RelationApiWriter::parameterName($parameter);
            $type = $sourceTags[$variable] ?? self::nativeTypeOf($parameter->type);

            $lines[] = "     * @param  {$type}  \${$variable}";
        }

        foreach ($asserts as $assert) {
            $lines[] = "     * @phpstan-assert-if-true {$assert}";
        }

        $lines[] = '     * @return bool';

        return $sentence."\n     *\n".implode("\n", $lines)."\n     */";
    }

    /**
     * The type as written in a signature, each class by the name it is written with, and mixed for no type.
     *
     * @param  Identifier|Node\Name|ComplexType|null  $type
     * @return string
     */
    private static function nativeTypeOf(Identifier|Node\Name|ComplexType|null $type = null): string
    {
        if ($type instanceof Node\Name) {
            return $type->getLast();
        }

        if ($type instanceof Identifier) {
            return $type->toString();
        }

        if ($type instanceof NullableType) {
            return '?'.self::nativeTypeOf($type->type);
        }

        if ($type instanceof UnionType) {
            return implode('|', array_map(self::nativeTypeOf(...), $type->types));
        }

        if ($type instanceof IntersectionType) {
            return implode('&', array_map(self::nativeTypeOf(...), $type->types));
        }

        return 'mixed';
    }

    /**
     * What each instanceof the condition holds on its top level proves when it answers yes, such as
     * LiteralNode $this->right, for a property of the object or a variable, with what the object's own answers it
     * calls prove about its properties.
     *
     * @param  ClassLike  $class
     * @param  Assign  $assign
     * @return list<string>
     */
    private static function assertsOf(ClassLike $class, Assign $assign): array
    {
        $asserts = [];
        $nodes = [$assign->expr];

        while ($nodes !== []) {
            $node = array_pop($nodes);

            if ($node instanceof Node\Expr\BinaryOp\BooleanAnd) {
                $nodes[] = $node->left;
                $nodes[] = $node->right;

                continue;
            }

            if ($node instanceof MethodCall && $node->var instanceof Variable && $node->var->name === 'this') {
                array_push($asserts, ...self::assertsOfClass($class, $node));

                continue;
            }

            $subject = $node instanceof Node\Expr\Instanceof_ && $node->class instanceof Node\Name ? self::subjectOf($node->expr) : null;

            if ($subject !== null) {
                $asserts[] = $node->class->getLast().' '.$subject;
            }
        }

        return $asserts;
    }

    /**
     * What the object's own answer the call reaches proves about the object's properties when it answers yes.
     *
     * @param  ClassLike  $class
     * @param  MethodCall  $call
     * @return list<string>
     */
    private static function assertsOfClass(ClassLike $class, MethodCall $call): array
    {
        $called = $call->name instanceof Identifier ? $class->getMethod($call->name->toString()) : null;
        $comment = $called?->getDocComment();
        $asserts = [];

        if ($comment === null) {
            return $asserts;
        }

        foreach (explode("\n", $comment->getText()) as $line) {
            $tag = trim(ltrim(trim($line), '*'));

            if (str_starts_with($tag, '@phpstan-assert-if-true ') && str_contains($tag, '$this->')) {
                $asserts[] = substr($tag, strlen('@phpstan-assert-if-true '));
            }
        }

        return $asserts;
    }

    /**
     * How a tag names the value an instanceof tests: $this->property or $variable; none for anything else.
     */
    private static function subjectOf(Node\Expr $value): string|null
    {
        $isObjectProperty = $value instanceof Node\Expr\PropertyFetch && $value->var instanceof Variable
            && $value->var->name === 'this' && $value->name instanceof Identifier;

        if ($isObjectProperty) {
            return '$this->'.$value->name->toString();
        }

        if ($value instanceof Variable && is_string($value->name)) {
            return '$'.$value->name;
        }

        return null;
    }

    /**
     * A copy of the parameter without its default or promotion.
     */
    private static function copyOf(Param $parameter): Param
    {
        return new Param(new Variable(RelationApiWriter::parameterName($parameter)), null, $parameter->type);
    }

    /**
     * The doc comment's sentence, from the name: isSameSource gives "Whether it is same source.".
     */
    private static function sentenceOf(string $name): string
    {
        return 'Whether it '.Str::lower(Str::snake($name, ' ')).'.';
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a class whose methods work out answers from its own state.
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
                        'an answer on the object becomes a private method taking the parameters it reads',
                        new StateQuestionWriter(),
                        ['tests/Fixtures/RefactorTools/StateQuestions/Lamp.php'],
                    ),
                    new ToolFixtureCase(
                        'an answer read after what it reads changed stays, and one that still holds moves',
                        new StateQuestionWriter(),
                        ['tests/Fixtures/RefactorTools/StateQuestions/Kettle.php'],
                    ),
                ];
            }
        };
    }
}
