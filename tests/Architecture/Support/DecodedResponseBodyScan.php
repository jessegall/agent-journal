<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The places that decode a response's body as JSON by hand, json_decode($response->body()) or through a variable the
 * function filled from it, where the response's own json() reads it.
 *
 * @implements FileScan<array{line: int, fault: string}>
 */
final readonly class DecodedResponseBodyScan implements FileScan
{
    public function key(): string
    {
        return 'decoded-response-body-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $fault = "a response body decoded by hand: read it with the response's json()";
        $results = [];

        foreach ($finder->findInstanceOf($file->statements, Node\FunctionLike::class) as $function) {
            $statements = $function->getStmts() ?? [];
            $bodyVariables = self::bodyVariablesIn($statements);

            foreach ($finder->findInstanceOf($statements, FuncCall::class) as $call) {
                $isDecode = $call->name instanceof Node\Name && $call->name->getLast() === 'json_decode';
                $decoded = $isDecode ? $call->getArgs()[0]->value ?? null : null;

                if ($decoded !== null && self::isFromBody($decoded, $bodyVariables)) {
                    $results[] = ['line' => $call->getStartLine(), 'fault' => $fault];
                }
            }
        }

        return $results;
    }

    /**
     * @param  list<string>  $bodyVariables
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

        foreach (new NodeFinder()->findInstanceOf($statements, Assign::class) as $assign) {
            if ($assign->var instanceof Variable && is_string($assign->var->name) && self::readsBody($assign->expr)) {
                $names[] = $assign->var->name;
            }
        }

        return $names;
    }

    private static function readsBody(Node\Expr $value): bool
    {
        $calls = new NodeFinder()->findInstanceOf([$value], MethodCall::class);

        return array_any($calls, self::isBodyRead(...));
    }

    private static function isBodyRead(MethodCall $call): bool
    {
        return $call->name instanceof Node\Identifier && $call->name->toString() === 'body' && $call->getArgs() === [];
    }
}
