<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\ModelResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Expression;

final readonly class ResolverRelationshipRead
{
    private function __construct(
        public Param $resolver,
        public Expression $statement,
        public string $record,
        public string $related,
        public string $relationship,
    ) {}

    public static function after(Stmt $resolved, Stmt $read, Param ...$parameters): self|null
    {
        $record = self::assignment($resolved);
        $related = self::assignment($read);

        if ($record === null || $related === null || ! $read instanceof Expression
            || ! $record->var instanceof Variable || ! is_string($record->var->name)
            || ! $related->var instanceof Variable || ! is_string($related->var->name)
            || $record->var->name === $related->var->name
            || ! $record->expr instanceof MethodCall || ! self::calls($record->expr, 'resolve')
            || ! $related->expr instanceof MethodCall || ! $related->expr->var instanceof MethodCall) {
            return null;
        }

        $relationship = $related->expr->var;

        if (! $relationship->name instanceof Identifier || $relationship->args !== []
            || ! self::isVariable($relationship->var, $record->var->name)) {
            return null;
        }

        foreach ($parameters as $parameter) {
            $model = self::modelOf($parameter, $record->expr->var);

            if ($model === null || ! self::canLoad($model, $relationship->name->toString(), $related->expr)) {
                continue;
            }

            return new self($parameter, $read, $record->var->name, $related->var->name, $relationship->name->toString());
        }

        return null;
    }

    private static function assignment(Stmt $statement): Assign|null
    {
        if ($statement instanceof Expression && $statement->expr instanceof Assign) {
            return $statement->expr;
        }

        return null;
    }

    private static function calls(MethodCall $call, string $method): bool
    {
        return $call->name instanceof Identifier && $call->name->toString() === $method && $call->args === [];
    }

    public static function isVariable(Expr $expression, string $name): bool
    {
        return $expression instanceof Variable && $expression->name === $name;
    }

    /** @return Reflector<Model>|null */
    private static function modelOf(Param $parameter, Expr $reader): Reflector|null
    {
        if ($parameter->flags === 0 || ! $parameter->type instanceof Name
            || ! $parameter->var instanceof Variable || ! is_string($parameter->var->name)) {
            return null;
        }

        while ($reader instanceof MethodCall && $reader->name instanceof Identifier
            && in_array($reader->name->toString(), ['one', 'locked', 'withScope'], true)) {
            $reader = $reader->var;
        }

        if (! $reader instanceof PropertyFetch || ! self::isVariable($reader->var, 'this')
            || ! $reader->name instanceof Identifier || $reader->name->toString() !== $parameter->var->name) {
            return null;
        }

        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === Optional::class
                    || ($attribute->name->toString() === Resolve::class
                        && ResolverShapeScan::delegateOf($attribute) !== ModelResolver::ONE)) {
                    return null;
                }
            }
        }

        $resolver = $parameter->type->toString();

        if (! Reflector::extendsType($resolver, ModelResolver::class)) {
            return null;
        }

        return Reflector::of($resolver::modelClass());
    }

    /** @param Reflector<Model> $model */
    private static function canLoad(Reflector $model, string $relationship, MethodCall $read): bool
    {
        if ((! self::calls($read, 'first') && ! self::calls($read, 'firstOrFail'))
            || ! $model->hasMethod($relationship)) {
            return false;
        }

        $type = $model->method($relationship)->returnType()->getOrElse(null);

        if ($type === null || ! $type->namesClass()
            || ! in_array($type->name(), [BelongsTo::class, HasOne::class], true)) {
            return false;
        }

        $comment = $model->documentationComment()->getOrElse('');
        $property = '/@property-read\s+(\S+)\s+\$'.preg_quote($relationship, '/').'\b/';

        if (preg_match($property, $comment, $match) !== 1) {
            return false;
        }

        $canBeMissing = str_starts_with($match[1], '?') || in_array('null', explode('|', $match[1]), true);

        return ! $canBeMissing || self::calls($read, 'first');
    }
}
