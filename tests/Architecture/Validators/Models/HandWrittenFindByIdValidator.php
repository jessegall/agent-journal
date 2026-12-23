<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A record found by one id by hand, Model::query()->whereKey($id)->option(), where the root model's findById($id)
 * says it. A list of ids and the model's own static::query() are left alone. Each fault is "line<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class HandWrittenFindByIdValidator extends CodeValidator
{
    /**
     * The names a model refers to itself by, which findById itself uses.
     */
    private const array SELF_NAMES = ['static', 'self'];

    /**
     * The fault.
     */
    private const string FAULT = 'a lookup by id written by hand: call findById on the model';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'hand-written-find-by-id:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            if (self::isHandWrittenLookup($call)) {
                $faults[] = "{$call->getStartLine()}\t".self::FAULT;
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
        return 'Find a root model by one id with Model::findById($id), not query()->whereKey($id)->option().';
    }

    // ----------[ Internals ]----------

    /**
     * Whether the call is option() on whereKey(one id) on Model::query().
     */
    private static function isHandWrittenLookup(MethodCall $call): bool
    {
        $whereKey = $call->var;

        return self::isNamed($call, 'option')
            && $whereKey instanceof MethodCall
            && self::isNamed($whereKey, 'whereKey')
            && count($whereKey->args) === 1
            && self::isOneId($whereKey->args[0])
            && self::isModelQuery($whereKey->var);
    }

    private static function isNamed(MethodCall $call, string $name): bool
    {
        return $call->name instanceof Identifier && $call->name->toString() === $name;
    }

    /**
     * Whether the argument is a variable or a property that holds one id, not a list of them.
     */
    private static function isOneId(mixed $argument): bool
    {
        if (! $argument instanceof Arg) {
            return false;
        }

        $value = $argument->value;
        $name = match (true) {
            $value instanceof Variable && is_string($value->name) => $value->name,
            $value instanceof PropertyFetch && $value->name instanceof Identifier => $value->name->toString(),
            default => null,
        };

        return $name !== null && ! str_ends_with($name, 'Ids');
    }

    /**
     * Whether the expression is query() called on a model by its name.
     */
    private static function isModelQuery(Expr $expression): bool
    {
        return $expression instanceof StaticCall
            && $expression->class instanceof Name
            && ! in_array(strtolower($expression->class->toString()), self::SELF_NAMES, true)
            && $expression->name instanceof Identifier
            && $expression->name->toString() === 'query';
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                $fault = "\ta lookup by id written by hand: call findById on the model";

                return [
                    new FixtureCase(
                        'a lookup by one id is found, and findById itself and a list of ids are not',
                        ['tests/Fixtures/HandWrittenFindById'],
                        ["16{$fault}", "21{$fault}"],
                    ),
                ];
            }
        };
    }
}
