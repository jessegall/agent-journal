<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The places that decode a response's body as JSON by hand, json_decode($response->body()) or through a variable the
 * function filled from it, where the response's own json() reads it.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class DecodedResponseBodyScan extends CodeValidator
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'decoded-response-body-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $fault = "a response body decoded by hand: read it with the response's json()";
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Node\FunctionLike::class) as $function) {
            $statements = $function->getStmts() ?? [];
            $bodyVariables = self::bodyVariablesIn($statements);

            foreach (NodeIndex::findInstanceOf($statements, FuncCall::class) as $call) {
                $isDecode = $call->name instanceof Node\Name && $call->name->getLast() === 'json_decode';
                $decoded = $isDecode ? $call->getArgs()[0]->value ?? null : null;

                if ($decoded !== null && self::isFromBody($decoded, $bodyVariables)) {
                    $results[] = [
                        'line' => $call->getStartLine(),
                        'fault' => $fault,
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * @param  Node\Expr  $value
     * @param  list<string>  $bodyVariables
     * @return bool
     */
    private static function isFromBody(Node\Expr $value, array $bodyVariables): bool
    {
        if ($value instanceof Variable) {
            return in_array($value->name, $bodyVariables, true);
        }

        return self::readsBody($value);
    }

    /**
     * The names of the variables the statements fill from a response's body.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    private static function bodyVariablesIn(array $statements): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($statements, Assign::class) as $assign) {
            if ($assign->var instanceof Variable && is_string($assign->var->name) && self::readsBody($assign->expr)) {
                $names[] = $assign->var->name;
            }
        }

        return $names;
    }

    /**
     * @param  Node\Expr  $value
     * @return bool
     */
    private static function readsBody(Node\Expr $value): bool
    {
        $calls = NodeIndex::findInstanceOf([$value], MethodCall::class);

        return array_any($calls, self::isBodyRead(...));
    }

    /**
     * @param  MethodCall  $call
     * @return bool
     */
    private static function isBodyRead(MethodCall $call): bool
    {
        return $call->name instanceof Node\Identifier && $call->name->toString() === 'body' && $call->getArgs() === [];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('no response body is decoded by hand', ['tests/Fixtures/HandBuiltRequests'], [[
                        'line' => 33,
                        'fault' => 'a response body decoded by hand: read it with the response\'s json()',
                    ]]),
                    new FixtureCase('a body decoded through a variable is listed and json is not', ['tests/Fixtures/HandBuiltRequests'], [[
                        'line' => 33,
                        'fault' => 'a response body decoded by hand: read it with the response\'s json()',
                    ]]),
                ];
            }
        };
    }
}
