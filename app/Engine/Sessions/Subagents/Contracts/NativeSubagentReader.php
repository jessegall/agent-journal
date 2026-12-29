<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Subagents\Contracts;

use App\Engine\Options\Option;
use App\Engine\Sessions;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Engine\Sessions\Subagents\NativeSubagentReport;
use Illuminate\Container\Attributes\Bind;

/**
 * What the native children of the agents did, each found by the key its driver's reports give it.
 */
#[Bind(Sessions\Subagents\NativeSubagentReader::class)]
interface NativeSubagentReader
{
    /**
     * What the hook calls say about each of the native children, by its key.
     *
     * @param  list<string>  $keys
     * @return array<string, NativeSubagentReport>
     */
    public function reportsOf(array $keys): array;

    /**
     * The title and work of the native child from the call that started it.
     */
    public function jobOf(string $key): NativeSubagentReport;

    /**
     * The words of the native child's most recent stop; none when it gave no report.
     *
     * @param  string  $key
     * @return Option<string>
     */
    public function resultOf(string $key): Option;

    /**
     * The newest tools the native child used, the newest first, each with how it finished.
     *
     * @param  string  $key
     * @param  int  $limit  the most tools it gives
     * @return list<DriverRunToolCall>
     */
    public function toolCallsOf(string $key, int $limit = DriverRunStore::TOOL_CALLS_LIMIT): array;

    /**
     * The one tool the native child used in the request, however long ago; none for a request of another.
     *
     * @param  string  $key
     * @param  string  $requestId
     * @return Option<DriverRunToolCall>
     */
    public function toolCallOf(string $key, string $requestId): Option;

    /**
     * The newest changes the native child made to files of its project, the newest first.
     *
     * @param  string  $key
     * @return list<DriverRunFileChangeResource>
     */
    public function fileChangesOf(string $key): array;
}
