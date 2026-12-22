<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\NativeSubagentReport;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunFileChange;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\States\Enums\HookType;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads what the native children of the agents did from the hook calls and file changes of the runs they ran in.
 */
final readonly class NativeSubagentReader implements Contracts\NativeSubagentReader
{
    /**
     * The most tool calls and file changes one read gives.
     */
    private const int READ_LIMIT = 50;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reportsOf(array $keys): array
    {
        $dispatches = self::hookCalls()->dispatchingSubagents($keys)->with('root')->get()
            ->keyBy(static fn (DriverRunHookCall $call): string => $call->dispatched_subagent_key->get());

        $newestTools = self::newestCallsOf($keys, HookType::ToolRequested);
        $stops = self::newestCallsOf($keys, HookType::SubagentStopped);

        $reports = [];

        foreach ($keys as $key) {
            $reports[$key] = self::reportOf(
                Option::fromValue($dispatches->get($key)),
                Option::fromValue($newestTools->get($key)),
                Option::fromValue($stops->get($key)),
            );
        }

        return $reports;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolCallsOf(string $key): array
    {
        $requests = self::hookCalls()
            ->bySubagents([$key])
            ->toolRequestsNewestFirst()
            ->limit(self::READ_LIMIT)
            ->with('root')
            ->get();

        return $requests
            ->groupBy('driver_run_id')
            ->flatMap(static fn (Collection $calls): array => $calls->firstOrFail()->root->toolCallsOfSubagent($calls))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileChangesOf(string $key): array
    {
        $changes = DriverRunFileChange::queryUnder(DriverRun::query())
            ->bySubagent($key)
            ->newestFirst()
            ->limit(self::READ_LIMIT)
            ->with('root')
            ->get();

        return $changes
            ->groupBy('driver_run_id')
            ->flatMap(
                static fn (Collection $made): array => $made->firstOrFail()->root->projectFileChangesOfSubagent($made),
            )
            ->values()
            ->all();
    }

    /**
     * What the calls about one native child report of it.
     *
     * @param  Option<DriverRunHookCall>  $dispatch  the call that started it
     * @param  Option<DriverRunHookCall>  $newestTool
     * @param  Option<DriverRunHookCall>  $stop
     * @return NativeSubagentReport
     */
    private static function reportOf(Option $dispatch, Option $newestTool, Option $stop): NativeSubagentReport
    {
        $title = $dispatch->flatMap(self::detailOf(...));
        $work = $dispatch->flatMap(self::handedWorkOf(...));
        $result = $stop->flatMap(self::closingWordsOf(...));

        return new NativeSubagentReport($title, $work, $newestTool->map(self::resourceOf(...)), $result);
    }

    /**
     * The hook calls of every run, to limit to those about the native children.
     *
     * @return ModelQuery<DriverRunHookCall>
     */
    private static function hookCalls(): ModelQuery
    {
        return DriverRunHookCall::queryUnder(DriverRun::query());
    }

    /**
     * The newest hook call of the event each native child made, by its key.
     *
     * @param  list<string>  $keys
     * @param  HookType  $event
     * @return Collection<string, DriverRunHookCall>
     */
    private static function newestCallsOf(array $keys, HookType $event): Collection
    {
        return self::hookCalls()->newestOfSubagents($keys, $event)->get()
            ->keyBy(static fn (DriverRunHookCall $call): string => $call->native_subagent_key->get());
    }

    /**
     * The call as it is read outside the engine.
     */
    private static function resourceOf(DriverRunHookCall $call): DriverRunHookCallResource
    {
        return $call->asResource();
    }

    /**
     * The few words of the call for the work it hands over.
     *
     * @param  DriverRunHookCall  $dispatch
     * @return Option<string>
     */
    private static function detailOf(DriverRunHookCall $dispatch): Option
    {
        return $dispatch->detail;
    }

    /**
     * The work the tool of the call gave a native child.
     *
     * @param  DriverRunHookCall  $dispatch
     * @return Option<string>
     */
    private static function handedWorkOf(DriverRunHookCall $dispatch): Option
    {
        return $dispatch->root->toolUseOf($dispatch->payload)->handedWork;
    }

    /**
     * What the native child wrote as it stopped.
     *
     * @param  DriverRunHookCall  $stop
     * @return Option<string>
     */
    private static function closingWordsOf(DriverRunHookCall $stop): Option
    {
        return $stop->asResource()->closingWords();
    }
}
