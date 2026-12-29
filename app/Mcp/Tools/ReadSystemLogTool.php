<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\SystemLog\Data\LoggedExceptionData;
use App\Engine\SystemLog\Models\SystemLogEntry;
use App\Engine\SystemLog\Policies\SystemLogEntryPolicy;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Reads one entry of the system log whole, with its data and the calls that led to its exception.
 */
#[Name('system_log_read')]
#[Policy(SystemLogEntry::class, Authorize::Read)]
#[UseWords('core.mcp.tools.read_system_log.done')]
#[Description('core.mcp.tools.read_system_log.description')]
final class ReadSystemLogTool extends JournalTool
{
    /**
     * Gives the entry, for the owners of the journal and the agents that work for them alone.
     */
    public function handle(Request $request, CurrentActor $current, SystemLogEntryPolicy $policy): Response
    {
        if (! $policy->access($current->actor())) {
            return self::unknownEntry();
        }

        return SystemLogEntry::query()
            ->whereKey($request->string('entry')->toString())
            ->option()
            ->filter($this->allows(...))
            ->map(self::entryOf(...))
            ->getOrCall(self::unknownEntry(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['entry' => $schema->string()->description(__('core.mcp.tools.read_system_log.entry'))->required()];
    }

    /**
     * The entry with the calls of its exception that say most.
     */
    private static function entryOf(SystemLogEntry $entry): Response
    {
        $resource = $entry->asResource();

        $exception = $resource->exception
            ->map(static fn (LoggedExceptionData $logged): array => $logged->shortened()->toArray());

        return Response::json([
            ...$resource->toArray(),
            ...$exception->map(static fn (array $fields): array => ['exception' => $fields])->getOrElse([]),
        ]);
    }

    /**
     * The answer for an entry that is not there, or not for who asks.
     */
    private static function unknownEntry(): Response
    {
        return Response::error(__('core.mcp.tools.read_system_log.unknown'));
    }
}
