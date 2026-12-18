<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds $this->api->read(...)->getOrThrow(Refused::missing()) in a class, where the property is another domain's API
 * and the refusal's name only says the record is missing (missing, gone, unknown, noLamp, lampMissing): the read's OrFail
 * sibling says the same.
 */
final class ApiOrFailReader
{
    /**
     * The names of refusals that only say a record is missing.
     */
    private const array MISSING_NAMES = [
        'missing',
        'gone',
        'notFound',
        'unknown',
        'unavailable',
    ];

    /**
     * The endings of refusal names that only say a record is missing.
     */
    private const array MISSING_ENDINGS = [
        'Missing',
        'Gone',
        'Unavailable',
    ];

    /**
     * Each such read in the class.
     *
     * @param  Class_  $class
     * @return list<ApiOrFailRead>
     */
    public static function readsIn(Class_ $class): array
    {
        $apis = self::apiPropertiesOf($class);
        $reads = [];

        foreach (NodeIndex::findInstanceOf($class->stmts, MethodCall::class) as $call) {
            $read = self::readOf($call, $apis);

            if ($read !== null) {
                $reads[] = $read;
            }
        }

        return $reads;
    }

    /**
     * The read the getOrThrow call ends, or none.
     *
     * @param  MethodCall  $call
     * @param  array<string, string>  $apis
     * @return ApiOrFailRead|null
     */
    private static function readOf(MethodCall $call, array $apis): ApiOrFailRead|null
    {
        $isGetOrThrow = $call->name instanceof Identifier && $call->name->toString() === 'getOrThrow' && count($call->args) === 1;
        $read = $call->var;

        if (! $isGetOrThrow || ! $read instanceof MethodCall || ! $read->name instanceof Identifier) {
            return null;
        }

        $property = $read->var;

        $isApiRead = $property instanceof PropertyFetch && $property->var instanceof Variable && $property->var->name === 'this'
            && $property->name instanceof Identifier && isset($apis[$property->name->toString()]);

        if (! $isApiRead || ! self::isMissingRefusal($call->args[0])) {
            return null;
        }

        return new ApiOrFailRead($call, $read, $apis[$property->name->toString()], $read->name->toString());
    }

    /**
     * Whether the argument is a refusal whose name only says the record is missing.
     */
    private static function isMissingRefusal(Node $argument): bool
    {
        $refusal = $argument instanceof Arg ? $argument->value : null;

        if (! $refusal instanceof StaticCall || ! $refusal->name instanceof Identifier) {
            return false;
        }

        $name = $refusal->name->toString();
        $startsWithNo = str_starts_with($name, 'no') && ctype_upper($name[2] ?? '');

        return $startsWithNo || in_array($name, self::MISSING_NAMES, true) || self::endsAsMissing($name);
    }

    /**
     * Whether the name ends in a word that says the record is missing.
     */
    private static function endsAsMissing(string $name): bool
    {
        foreach (self::MISSING_ENDINGS as $ending) {
            if (str_ends_with($name, $ending)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The class's promoted properties typed as an API, by name, with the API's full name.
     *
     * @param  Class_  $class
     * @return array<string, string>
     */
    private static function apiPropertiesOf(Class_ $class): array
    {
        $apis = [];

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $type = $parameter->type;

            $isApi = $parameter->flags !== 0 && $type instanceof Name && str_ends_with($type->toString(), 'Api')
                && $parameter->var instanceof Variable && is_string($parameter->var->name);

            if ($isApi) {
                $resolved = $type->getAttribute('resolvedName', $type);

                $apis[$parameter->var->name] = $resolved instanceof Name ? $resolved->toString() : $type->toString();
            }
        }

        return $apis;
    }
}
