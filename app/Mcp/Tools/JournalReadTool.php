<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Access\Contracts\ReadGrant;
use App\Mcp\Contracts\McpCall;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\Reads\ReadOnlyTransaction;
use App\Mcp\Support\ToolArgumentSet;
use App\Support\Reads\Data\ReadRequest;
use App\Support\Reads\ReadOnlyRange;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;

/**
 * A journal tool that only reads: it hands its checked arguments to one reader and answers with what that returns.
 * A read tool carries #[IsReadOnly].
 */
abstract class JournalReadTool extends JournalTool
{
    /**
     * The read that discovers the tool before any arguments are given.
     */
    public function discoveryRequest(): ReadRequest
    {
        return ReadRequest::forDiscovery($this->name());
    }

    /**
     * The read a call of the tool makes with its arguments.
     */
    public function readRequest(ToolArgumentSet $arguments): ReadRequest
    {
        return new ReadRequest($this->name());
    }

    /**
     * The read of one record, targeted at the record the id argument names so a grant scoped to it admits it.
     */
    protected function recordReadRequest(ToolArgumentSet $arguments, string $idArgument): ReadRequest
    {
        return ReadRequest::forRecord($this->name(), $idArgument, $arguments->ulid($idArgument));
    }

    /**
     * Answers a call of the read tool once the read grant allows it, so its reply is recorded and repeated. The read
     * runs in a read-only stretch and transaction: a command it sends is refused, and so is any write to the database.
     */
    final public function handle(
        Request $request,
        McpCall $call,
        ReadGrant $reads,
        ReadOnlyRange $range,
        ReadOnlyTransaction $transaction,
    ): ResponseFactory {
        return $call->replyTool(
            $this->name(),
            $request->all(),
            fn () => $this->readWithinRange($request, $reads, $range, $transaction),
        );
    }

    /**
     * The tool's answer to the read its arguments ask for.
     */
    abstract protected function read(ToolArgumentSet $arguments): ToolResult;

    private function readWithinRange(
        Request $request,
        ReadGrant $reads,
        ReadOnlyRange $range,
        ReadOnlyTransaction $transaction,
    ): ToolResult {
        $arguments = $this->arguments($request);
        $reads->assertAllowed($this->readRequest($arguments));

        return $range->during(
            "the read tool {$this->name()}",
            fn () => $this->readInTransaction($transaction, $arguments),
        );
    }

    private function readInTransaction(ReadOnlyTransaction $transaction, ToolArgumentSet $arguments): ToolResult
    {
        return $transaction->run(fn () => $this->read($arguments));
    }
}
