<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\Reflector;
use App\Engine\States\ActorState;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Support\DeclaredTypeReader;
use Tests\Support\ScanCache\ParsedFile;

final readonly class IfQuestionScope
{
    /**
     * @param  array<string, string>  $parameters
     */
    private function __construct(
        public Stmt\ClassLike $class,
        public bool $isStatic,
        public array $parameters,
    ) {}

    /**
     * @param  array<string, string>  $reviewedTypes
     */
    public static function for(Expr $condition, array $reviewedTypes = []): self|null
    {
        $class = DeclaredTypeReader::enclosing($condition, Stmt\ClassLike::class);
        $method = DeclaredTypeReader::enclosing($condition, Stmt\ClassMethod::class);
        $function = DeclaredTypeReader::enclosing($condition, FunctionLike::class);

        if ($class === null || $method === null || $function === null || self::dependsOnScope($condition)) {
            return null;
        }

        $parameters = self::parametersOf($condition, $function, $reviewedTypes);

        if ($parameters === null || self::resemblesStateListener($class, $parameters)) {
            return null;
        }

        return new self($class, self::isStatic($condition, $method), $parameters);
    }

    /**
     * @param  Expr  $condition
     * @param  FunctionLike  $function
     * @param  array<string, string>  $reviewedTypes
     * @return array<string, string>|null
     */
    private static function parametersOf(Expr $condition, FunctionLike $function, array $reviewedTypes): array|null
    {
        $parameters = [];
        $variables = new NodeFinder()->findInstanceOf([$condition], Expr\Variable::class);

        foreach ($variables as $variable) {
            $name = $variable->name;

            if (! is_string($name)) {
                return null;
            }

            if ($name === 'this' || isset($parameters[$name])) {
                continue;
            }

            $reviewed = $reviewedTypes[$name] ?? null;
            $type = $reviewed === null ? self::typeOf($variable, $function) : self::checkedType($reviewed);

            $uses = array_filter($variables, static fn (Expr\Variable $use) => $use->name === $name);

            if ($type === null && self::hasDefinedInput($variable, $function) && array_all($uses, self::acceptsAnyValue(...))) {
                $type = 'mixed';
            }

            if ($type === null) {
                return null;
            }

            $parameters[$name] = $type;
        }

        return $parameters;
    }

    /**
     * @param  array<string, string>  $parameters
     */
    private static function resemblesStateListener(Stmt\ClassLike $class, array $parameters): bool
    {
        $state = $class->namespacedName?->toString();
        $first = ltrim((string) reset($parameters), '?\\');

        return $state !== null && is_a($state, ActorState::class, true) && is_a($first, BusMessage::class, true);
    }

    /**
     * @param  string  $type
     * @return string|null
     */
    private static function checkedType(string $type): string|null
    {
        $allowed = '/^\??[A-Za-z_\\\\][A-Za-z_0-9\\\\]*(?:[|&][A-Za-z_\\\\][A-Za-z_0-9\\\\]*)*$/D';

        if (preg_match($allowed, $type) === 1) {
            return $type;
        }

        return null;
    }

    /**
     * @param  Expr\Variable  $variable
     * @param  FunctionLike  $function
     * @return string|null
     */
    private static function typeOf(Expr\Variable $variable, FunctionLike $function): string|null
    {
        $name = $variable->name;
        $type = null;

        foreach ($function->getParams() as $parameter) {
            if ($parameter->var instanceof Expr\Variable && $parameter->var->name === $name) {
                $type = $parameter->type === null ? null : new Standard()->prettyPrint([$parameter->type]);

                if ($parameter->variadic) {
                    $type = 'array';
                }
            }
        }

        foreach ($function->getStmts() ?? [] as $statement) {
            if ($statement->getEndFilePos() >= $variable->getStartFilePos()) {
                break;
            }

            if ($statement instanceof Stmt\Expression && $statement->expr instanceof Expr\Assign
                && $statement->expr->var instanceof Expr\Variable && $statement->expr->var->name === $name) {
                $type = self::assignedType($statement->expr->expr);
            }

            if (is_string($name) && $type !== null && $type !== 'null' && $statement instanceof Stmt\If_ && self::rejectsNull($statement, $name)) {
                $type = self::withoutNull($type);
            }
        }

        return $type;
    }

    /**
     * @param  Stmt\If_  $guard
     * @param  string  $variable
     * @return bool
     */
    private static function rejectsNull(Stmt\If_ $guard, string $variable): bool
    {
        $condition = $guard->cond;
        $first = $guard->stmts[0] ?? null;

        $exits = $first instanceof Stmt\Return_
            || ($first instanceof Stmt\Expression && $first->expr instanceof Expr\Throw_);

        return count($guard->stmts) === 1 && $exits && $guard->else === null && $guard->elseifs === []
            && $condition instanceof Expr\BinaryOp\Identical && $condition->left instanceof Expr\Variable
            && $condition->left->name === $variable && $condition->right instanceof Expr\ConstFetch
            && $condition->right->name->toLowerString() === 'null';
    }

    /**
     * @param  string  $type
     * @return string
     */
    private static function withoutNull(string $type): string
    {
        if (str_starts_with($type, '?')) {
            return substr($type, 1);
        }

        return implode('|', array_diff(explode('|', $type), ['null']));
    }

    /**
     * @param  Expr  $value
     * @return string|null
     */
    private static function assignedType(Expr $value): string|null
    {
        if ($value instanceof Expr\BinaryOp\Coalesce && $value->right instanceof Expr\Throw_) {
            $type = self::assignedType($value->left);

            if ($type === null) {
                return null;
            }

            return self::withoutNull($type);
        }

        if ($value instanceof Expr\FuncCall && $value->name instanceof Name) {
            $name = self::knownFunction($value->name);

            if ($name !== null) {
                $function = $name(...);
                $type = Reflector::closureSignature($function)->returnType->getOrElse(null);

                if ($type === null) {
                    return null;
                }

                return self::typeCode($type);
            }
        }

        $replyType = self::replyType($value);

        if ($replyType !== null) {
            return $replyType;
        }

        return match (true) {
            $value instanceof Expr\New_ && $value->class instanceof Name => new Standard()->prettyPrint([
                $value->class,
            ]),
            $value instanceof Expr\Array_ || $value instanceof Expr\Cast\Array_ => 'array',
            $value instanceof Node\Scalar\String_ || $value instanceof Expr\Cast\String_ => 'string',
            $value instanceof Node\Scalar\Int_ || $value instanceof Expr\Cast\Int_ => 'int',
            $value instanceof Node\Scalar\Float_ || $value instanceof Expr\Cast\Double => 'float',
            $value instanceof Expr\BooleanNot || $value instanceof Expr\Cast\Bool_ => 'bool',
            $value instanceof Expr\ConstFetch && in_array($value->name->toLowerString(), [
                'true',
                'false',
            ], true) => 'bool',
            default => null,
        };
    }

    /**
     * @param  Expr  $value
     * @return string|null
     */
    private static function replyType(Expr $value): string|null
    {
        if ((! $value instanceof Expr\MethodCall && ! $value instanceof Expr\StaticCall)
            || ! $value->name instanceof Node\Identifier) {
            return null;
        }

        $receiver = $value instanceof Expr\StaticCall ? $value->class : $value->var;
        $class = self::receiverClass($receiver);
        $method = $value->name->toString();

        if ($class === null || ! ParsedFile::isLoadable($class)) {
            return null;
        }

        $type = ParsedFile::reflectionOf($class);

        if (! $type->hasMethod($method)) {
            return null;
        }

        $reply = $type->method($method)->returnType();

        if ($reply->isEmpty()) {
            return null;
        }

        return self::typeCode($reply->get(), new Some($class));
    }

    /**
     * @param  Node  $receiver
     * @return string|null
     */
    private static function receiverClass(Node $receiver): string|null
    {
        $class = DeclaredTypeReader::enclosing($receiver, Stmt\ClassLike::class);
        $ownerClass = $class?->namespacedName?->toString();

        if ($receiver instanceof Name) {
            return match ($receiver->toLowerString()) {
                'self', 'static' => $ownerClass,
                'parent' => $class instanceof Stmt\Class_ ? $class->extends?->toString() : null,
                default => $receiver->toString(),
            };
        }

        if ($receiver instanceof Expr\Variable && $receiver->name === 'this') {
            return $ownerClass;
        }

        if (! $receiver instanceof Expr\PropertyFetch || ! $receiver->var instanceof Expr\Variable
            || $receiver->var->name !== 'this') {
            return null;
        }

        $reader = new DeclaredTypeReader(static fn () => null);
        $types = array_values(array_diff($reader->typesOf($receiver), ['null']));

        if (count($types) === 1) {
            return $types[0];
        }

        return null;
    }

    /**
     * @param  DeclaredType  $type
     * @param  Option<string>  $receiver  the class static and self stand for; none outside a class
     * @return string|null
     */
    private static function typeCode(DeclaredType $type, Option $receiver = new None()): string|null
    {
        $native = preg_replace_callback('/[A-Za-z_][A-Za-z0-9_\\\\]*/', static function (array $token) use ($receiver): string {
            $name = $token[0];

            if ($name === 'static' || $name === 'self') {
                $pieces = ['\\', ...$receiver];

                return implode($pieces);
            }

            if (! ParsedFile::isLoadable($name)) {
                return $name;
            }

            return '\\'.$name;
        }, $type->text);

        if (in_array($native, ['never', 'void'], true)) {
            return null;
        }

        return $native;
    }

    /**
     * @param  Expr\Variable  $variable
     * @return bool
     */
    private static function acceptsAnyValue(Expr\Variable $variable): bool
    {
        $expression = $variable->getAttribute('parent');

        if ($expression instanceof Expr\Instanceof_ || $expression instanceof Expr\BooleanNot
            || $expression instanceof Expr\BinaryOp\Identical || $expression instanceof Expr\BinaryOp\NotIdentical) {
            return true;
        }

        if (! $expression instanceof Node\Arg) {
            return false;
        }

        $call = $expression->getAttribute('parent');

        return $call instanceof Expr\FuncCall && $call->name instanceof Name && str_starts_with($call->name->getLast(), 'is_');
    }

    /**
     * @param  Expr\Variable  $variable
     * @param  FunctionLike  $function
     * @return bool
     */
    private static function hasDefinedInput(Expr\Variable $variable, FunctionLike $function): bool
    {
        foreach ($function->getParams() as $parameter) {
            if ($parameter->var instanceof Expr\Variable && $parameter->var->name === $variable->name) {
                return true;
            }
        }

        for ($enclosing = $variable->getAttribute('parent'); $enclosing instanceof Node && $enclosing !== $function; $enclosing = $enclosing->getAttribute('parent')) {
            if ($enclosing instanceof Stmt\Foreach_ && self::hasNamedVariable($enclosing->valueVar, $variable)) {
                return true;
            }

            if ($enclosing instanceof Stmt\Foreach_ && self::hasNamedVariable($enclosing->keyVar, $variable)) {
                return true;
            }

            if ($enclosing instanceof Stmt\Catch_ && self::hasNamedVariable($enclosing->var, $variable)) {
                return true;
            }
        }

        foreach ($function->getStmts() ?? [] as $statement) {
            if ($statement->getEndFilePos() >= $variable->getStartFilePos()) {
                break;
            }

            $assign = $statement instanceof Stmt\Expression ? $statement->expr : null;

            if ($assign instanceof Expr\Assign && $assign->var instanceof Expr\Variable && $assign->var->name === $variable->name) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Expr|null  $bound
     * @param  Expr\Variable  $variable
     * @return bool
     */
    private static function hasNamedVariable(Expr|null $bound, Expr\Variable $variable): bool
    {
        return $bound instanceof Expr\Variable && $bound->name === $variable->name;
    }

    /**
     * @param  Expr  $condition
     * @param  Stmt\ClassMethod  $method
     * @return bool
     */
    private static function isStatic(Expr $condition, Stmt\ClassMethod $method): bool
    {
        for ($enclosing = $condition->getAttribute('parent'); $enclosing instanceof Node; $enclosing = $enclosing->getAttribute('parent')) {
            if ($enclosing === $method) {
                return $method->isStatic();
            }

            if (($enclosing instanceof Expr\Closure || $enclosing instanceof Expr\ArrowFunction) && $enclosing->static) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Expr  $condition
     * @return bool
     */
    private static function dependsOnScope(Expr $condition): bool
    {
        return new NodeFinder()->findFirst([$condition], self::isScopeSensitive(...)) !== null;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isScopeSensitive(Node $node): bool
    {
        return $node instanceof Expr\Assign
            || $node instanceof Expr\AssignOp
            || $node instanceof Expr\AssignRef
            || $node instanceof Expr\Closure
            || $node instanceof Expr\ArrowFunction
            || $node instanceof Expr\Eval_
            || $node instanceof Expr\Yield_
            || $node instanceof Expr\YieldFrom
            || $node instanceof Expr\PreInc
            || $node instanceof Expr\PostInc
            || $node instanceof Expr\PreDec
            || $node instanceof Expr\PostDec
            || $node instanceof Node\Scalar\MagicConst
            || $node instanceof Expr\Include_
            || ($node instanceof Expr\FuncCall && self::hasScopeSensitiveArguments($node));
    }

    /**
     * @param  Expr\FuncCall  $call
     * @return bool
     */
    private static function hasScopeSensitiveArguments(Expr\FuncCall $call): bool
    {
        if (! $call->name instanceof Name) {
            return true;
        }

        $function = self::knownFunction($call->name);

        if ($function === null || in_array($function, [
            'compact',
            'extract',
            'get_defined_vars',
            'func_get_arg',
            'func_get_args',
            'func_num_args',
        ], true)) {
            return true;
        }

        $signature = new \ReflectionFunction($function);
        $parameters = $signature->getParameters();

        foreach ($call->args as $index => $argument) {
            if (! $argument instanceof Node\Arg || $argument->unpack || $argument->name !== null) {
                return true;
            }

            if (($parameters[$index] ?? null)?->isPassedByReference()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Name  $name
     * @return callable-string|null
     */
    private static function knownFunction(Name $name): string|null
    {
        $written = strtolower($name->toString());
        $namespacedName = $name->getAttribute('namespacedName', $name);
        $resolved = $namespacedName instanceof Name ? strtolower($namespacedName->toString()) : $written;

        if (function_exists($resolved)) {
            return $resolved;
        }

        if (function_exists($written)) {
            return $written;
        }

        return null;
    }
}
