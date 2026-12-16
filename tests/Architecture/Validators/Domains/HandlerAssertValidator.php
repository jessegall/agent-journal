<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A command handler that calls an assert method: a model asserts its own rules inside the constructor or change it
 * offers, and the handler only calls that. Each fault is "line<TAB>Handler calls assert...".
 *
 * @extends CodeValidator<string>
 */
final readonly class HandlerAssertValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'handler-assert:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! self::isHandler($class)) {
                continue;
            }

            foreach (NodeIndex::find($class->stmts, self::callsAssert(...)) as $call) {
                $method = $call instanceof MethodCall || $call instanceof StaticCall ? $call->name : null;
                $name = $method instanceof Identifier ? $method->toString() : '';

                $faults[] = "{$call->getStartLine()}\t{$class->name} calls {$name}";
            }

            foreach (NodeIndex::findInstanceOf($class->stmts, Throw_::class) as $throw) {
                $faults[] = "{$throw->getStartLine()}\t{$class->name} throws";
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
        return 'A handler asserts and throws nothing: call the assert inside the model\'s constructor or change the handler '
            .'calls, so the model checks its own rules; a refusal from outside comes from the class that reads it.';
    }

    /**
     * Whether the class handles a command: it carries #[Handles].
     */
    public static function isHandler(Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Handles') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the node calls a method named assert....
     */
    private static function callsAssert(Node $node): bool
    {
        $isCall = $node instanceof MethodCall || $node instanceof StaticCall;

        return $isCall && $node->name instanceof Identifier && str_starts_with($node->name->toString(), 'assert');
    }

    // ----------[ Tests ]----------

    /**
     * A handler calling a model's assert is found, and the model calling its own is not.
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
                        'a handler calling an assert, on a model or its class, is found, and a model calling its own is not',
                        [
                            'tests/Fixtures/HandlerAsserts',
                        ],
                        [
                            "14\tFlyKiteHandler calls assertTied",
                            "15\tFlyKiteHandler calls assertLaunchable",
                        ],
                    ),
                    new FixtureCase(
                        'a handler that checks and throws itself is found',
                        [
                            'tests/Fixtures/HandlerThrows',
                        ],
                        [
                            "15\tLandKiteHandler throws",
                        ],
                    ),
                ];
            }
        };
    }
}
