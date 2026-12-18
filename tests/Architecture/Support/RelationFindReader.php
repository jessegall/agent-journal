<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Attributes\Generated;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads the generated find reads of relations whose Option the code only asks whether it holds a record.
 */
final class RelationFindReader
{
    /**
     * The key the generated reads of a model's relations carry.
     */
    private const string GENERATED_KEY = 'model-api';

    /**
     * What the name of a read that finds one record starts with.
     */
    private const string FIND = 'find';

    /**
     * The questions of an Option that ask only whether it holds something.
     */
    private const array QUESTIONS = [
        'isDefined',
        'isEmpty',
    ];

    /**
     * The name of the read that answers whether the relation has a record.
     */
    public static function hasNameOf(string $find): string
    {
        return 'has'.substr($find, strlen(self::FIND));
    }

    /**
     * The name of the method the call names; none for a name worked out while it runs.
     */
    public static function nameOf(MethodCall $call): string
    {
        if ($call->name instanceof Identifier) {
            return $call->name->toString();
        }

        return '';
    }

    /**
     * The names of the methods the generated classes declare.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    public static function generatedNamesIn(array $statements): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($statements, ClassLike::class) as $class) {
            if (self::isGenerated($class)) {
                $names = [
                    ...$names,
                    ...self::methodNamesOf($class),
                ];
            }
        }

        return $names;
    }

    /**
     * The names of the finding methods every other class declares, whose calls are no read of a relation.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    public static function declaredFindsIn(array $statements): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($statements, ClassLike::class) as $class) {
            if (! self::isGenerated($class)) {
                $names = [
                    ...$names,
                    ...array_filter(self::methodNamesOf($class), self::isFind(...)),
                ];
            }
        }

        return $names;
    }

    /**
     * The finding calls whose Option is only asked whether it holds something.
     *
     * @param  array<Node>  $statements
     * @return list<MethodCall>
     */
    public static function replaceableFindsIn(array $statements): array
    {
        $finds = [];

        foreach (NodeIndex::findInstanceOf($statements, MethodCall::class) as $call) {
            if (self::isFind(self::nameOf($call)) && self::questionsOf($call) !== []) {
                $finds[] = $call;
            }
        }

        return $finds;
    }

    /**
     * The questions asked of what the call finds, at the call itself or of the local it is kept in; none when the
     * Option is also used in another way.
     *
     * @param  MethodCall  $find
     * @return list<MethodCall>
     */
    public static function questionsOf(MethodCall $find): array
    {
        $parent = $find->getAttribute('parent');

        if (self::isQuestionOf($parent, $find)) {
            return [
                $parent,
            ];
        }

        $isKept = $parent instanceof Assign && $parent->var instanceof Variable
            && $parent->getAttribute('parent') instanceof Expression;

        if ($isKept) {
            return self::questionsOfLocal($parent);
        }

        return [];
    }

    /**
     * The questions asked of the local the assignment sets; none when the local is also read or set in another way.
     *
     * @param  Assign  $kept
     * @return list<MethodCall>
     */
    private static function questionsOfLocal(Assign $kept): array
    {
        $method = DeclaredTypeReader::enclosing($kept, ClassMethod::class);
        $questions = [];

        if (! $method instanceof ClassMethod) {
            return [];
        }

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Variable::class) as $variable) {
            if ($variable === $kept->var || ! NodeComparer::isSame($variable, $kept->var)) {
                continue;
            }

            $question = $variable->getAttribute('parent');

            if (! self::isQuestionOf($question, $variable)) {
                return [];
            }

            $questions[] = $question;
        }

        return $questions;
    }

    /**
     * Whether the node asks the Option only whether it holds something.
     *
     * @param  mixed  $node
     * @param  Node  $option
     * @return bool
     *
     * @phpstan-assert-if-true MethodCall $node
     */
    private static function isQuestionOf(mixed $node, Node $option): bool
    {
        return $node instanceof MethodCall && $node->var === $option
            && in_array(self::nameOf($node), self::QUESTIONS, true);
    }

    /**
     * Whether the name is that of a read that finds one record.
     */
    private static function isFind(string $name): bool
    {
        return str_starts_with($name, self::FIND) && ctype_upper(substr($name, strlen(self::FIND), 1));
    }

    /**
     * The names of the methods the class declares.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function methodNamesOf(ClassLike $class): array
    {
        return array_map(static fn (ClassMethod $method): string => $method->name->toString(), $class->getMethods());
    }

    /**
     * Whether the class holds the generated reads of a model's relations.
     */
    private static function isGenerated(ClassLike $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $key = $attribute->args[0]->value ?? null;

                if (self::isNamed($attribute->name, Generated::class) && $key instanceof String_ && $key->value === self::GENERATED_KEY) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the name stands for the class.
     */
    private static function isNamed(Name $name, string $class): bool
    {
        return $name->getAttribute('resolvedName', $name)->toString() === $class;
    }
}
