<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The lines on which a test sends a request: a route, an MCP tool or a host call through the test journal, or an HTTP
 * request from the test itself.
 *
 * @extends CodeValidator<int>
 */
final readonly class CommandTestRequestScan extends CodeValidator
{
    /**
     * The test journal's verbs that send a request.
     */
    private const array JOURNAL_REQUESTS = [
        'get',
        'post',
        'put',
        'patch',
        'delete',
        'jsonRoute',
        'mcpTool',
        'mcpFrame',
        'mcpRequest',
        'agentCall',
    ];

    /**
     * Laravel's verbs that send a request from a test.
     */
    private const array HTTP_REQUESTS = [
        'get',
        'getJson',
        'post',
        'postJson',
        'put',
        'putJson',
        'patch',
        'patchJson',
        'delete',
        'deleteJson',
        'json',
        'call',
    ];

    /**
     * Calls on the test that set a request up and hand the test back, as $this->actingAs($user)->post(...) does.
     */
    private const array REQUEST_SETUP = [
        'actingAs',
        'from',
        'withHeaders',
        'withHeader',
        'withSession',
        'withServerVariables',
        'withoutMiddleware',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'command-test-requests-2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $calls = NodeIndex::findOfTypes($file->statements, [Node\Expr\MethodCall::class], self::sendsRequestCall(...));
        $lines = array_unique(array_map(self::lineOf(...), $calls));

        sort($lines);

        return $lines;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function sendsRequestCall(Node $node): bool
    {
        return $node instanceof Expr\MethodCall && self::sendsRequest($node);
    }

    /**
     * @param  Node  $call
     * @return int
     */
    private static function lineOf(Node $call): int
    {
        return $call->getStartLine();
    }

    /**
     * A request call names its route, so a call with no argument, such as an Option's get(), sends none.
     */
    private static function sendsRequest(Expr\MethodCall $call): bool
    {
        if (! $call->name instanceof Identifier || $call->isPartialFunctionApplication() || $call->getArgs() === []) {
            return false;
        }

        $name = $call->name->toString();

        return match (true) {
            in_array($name, self::JOURNAL_REQUESTS, true) => self::isOnJournal($call->var),
            in_array($name, self::HTTP_REQUESTS, true) => self::isOnTheTest($call->var),
            default => false,
        };
    }

    /**
     * $this->journal or $journal, or a chain of the journal's own verbs that hands it back.
     */
    private static function isOnJournal(Expr $target): bool
    {
        return match (true) {
            $target instanceof Expr\PropertyFetch => $target->var instanceof Expr\Variable
                && $target->var->name === 'this'
                && $target->name instanceof Identifier
                && $target->name->toString() === 'journal',
            $target instanceof Expr\Variable => $target->name === 'journal',
            $target instanceof Expr\MethodCall => self::isOnJournal($target->var),
            default => false,
        };
    }

    /**
     * $this, or a chain of request set-up calls on it.
     */
    private static function isOnTheTest(Expr $target): bool
    {
        if ($target instanceof Expr\Variable) {
            return $target->name === 'this';
        }

        return $target instanceof Expr\MethodCall
            && $target->name instanceof Identifier
            && in_array($target->name->toString(), self::REQUEST_SETUP, true)
            && self::isOnTheTest($target->var);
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
                    new FixtureCase('a command test that posts or calls a tool is named with its lines', ['tests/Fixtures/CommandTests/PostingCommandScenario.php'], [
                        21,
                        23,
                        27,
                    ]),
                ];
            }
        };
    }
}
