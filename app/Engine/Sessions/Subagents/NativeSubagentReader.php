<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Subagents;

use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunFileChange;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Sessions\RunFiles;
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
        if ($keys === []) {
            return [];
        }

        $dispatches = self::dispatchesOf($keys);
        $currentTools = self::currentToolsOf($keys);
        $stops = self::newestCallsOf($keys, HookType::NativeStopped);

        $reports = [];

        foreach ($keys as $key) {
            $reports[$key] = self::reportOf(
                Option::fromValue($dispatches->get($key)),
                Option::fromArraysValue($currentTools, $key),
                Option::fromValue($stops->get($key)),
            );
        }

        return $reports;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function jobOf(string $key): NativeSubagentReport
    {
        $dispatch = Option::fromValue(self::dispatchesOf([$key])->get($key));

        return self::reportOf($dispatch);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resultOf(string $key): Option
    {
        $stop = self::newestCallsOf([$key], HookType::NativeStopped)->get($key);

        return Option::fromValue($stop)->flatMap(self::closingWordsOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolCallsOf(string $key, int $limit = DriverRunStore::TOOL_CALLS_LIMIT): array
    {
        $requests = self::hookCalls()
            ->byNatives([$key])
            ->toolRequestsNewestFirst()
            ->limit($limit)
            ->with('root')
            ->get();

        return $requests
            ->groupBy('driver_run_id')
            ->flatMap(static fn (Collection $calls): array => $calls->firstOrFail()->root->toolCallsOfNative($calls))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolCallOf(string $key, string $requestId): Option
    {
        $requests = self::hookCalls()
            ->byNatives([$key])
            ->toolRequestsNewestFirst()
            ->whereKey($requestId)
            ->with('root')
            ->get();

        return Option::fromValue($requests->first())
            ->flatMap(static fn (DriverRunHookCall $request): Option => Option::fromValue(
                array_first($request->root->toolCallsOfNative($requests)),
            ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileChangesOf(string $key): array
    {
        $changes = DriverRunFileChange::queryUnder(DriverRun::query())
            ->byNative($key)
            ->newestFirst()
            ->limit(self::READ_LIMIT)
            ->with('root')
            ->get();

        return $changes
            ->groupBy('driver_run_id')
            ->flatMap(
                static fn (Collection $made): array => RunFiles::of($made->firstOrFail()->root)->ofNative($made),
            )
            ->values()
            ->all();
    }

    /**
     * What the calls about one native child report of it.
     *
     * @param  Option<DriverRunHookCall>  $dispatch  the call that started it
     * @param  Option<ToolType>  $currentTool
     * @param  Option<DriverRunHookCall>  $stop
     * @return NativeSubagentReport
     */
    private static function reportOf(
        Option $dispatch = new None(),
        Option $currentTool = new None(),
        Option $stop = new None(),
    ): NativeSubagentReport {
        $title = $dispatch->flatMap(self::detailOf(...));
        $work = $dispatch->flatMap(self::handedWorkOf(...));
        $result = $stop->flatMap(self::closingWordsOf(...));

        return new NativeSubagentReport($title, $work, $currentTool, $result);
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
     * The calls that started each native child, by its key.
     *
     * @param  list<string>  $keys
     * @return Collection<string, DriverRunHookCall>
     */
    private static function dispatchesOf(array $keys): Collection
    {
        return self::hookCalls()->dispatchingNatives($keys)->with('root')->get()
            ->keyBy(static fn (DriverRunHookCall $call): string => $call->dispatched_native_key->get());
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
        return self::hookCalls()->newestOfNatives($keys, $event)->get()
            ->keyBy(static fn (DriverRunHookCall $call): string => $call->native_key->get());
    }

    /**
     * The sort of tool each native child uses now, by its key: its newest one, while that still runs.
     *
     * @param  list<string>  $keys
     * @return array<string, ToolType>
     */
    private static function currentToolsOf(array $keys): array
    {
        $newest = self::hookCalls()->newestOfNatives($keys, HookType::ToolRequested)->select('id');

        return self::hookCalls()
            ->whereIn('id', $newest)
            ->stillRunning()
            ->get(['native_key', 'tool_type'])
            ->mapWithKeys(static fn (DriverRunHookCall $call): array => [
                $call->native_key->get() => $call->tool_type,
            ])
            ->all();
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
