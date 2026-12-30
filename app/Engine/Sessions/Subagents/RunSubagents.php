<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Subagents;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Drivers\Subagents\NativeSubagentIdentity;
use App\Engine\Drivers\Subagents\NativeSubagentMessage;
use App\Engine\Drivers\Subagents\NativeSubagentMessageData;
use App\Engine\Drivers\Subagents\NativeSubagentSighting;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use Illuminate\Support\Str;

/**
 * The native children one run's hook calls tell of: which one starts, stops, works or writes, and what it is named.
 */
final readonly class RunSubagents
{
    /**
     * The most characters of a job a native child is named after.
     */
    private const int NATIVE_NAME_LIMIT = 120;

    /**
     * The most starts and stops of native children read to know which still run.
     */
    private const int NATIVE_EVENTS_LIMIT = 200;

    private function __construct(private DriverRun $run) {}

    /**
     * @param  DriverRun  $run
     * @return self
     */
    public static function of(DriverRun $run): self
    {
        return new self($run);
    }

    /**
     * What the hook call of the run reports about a native child; none for a payload that reports none.
     *
     * @param  DriverRunHookCall  $hookCall
     * @param  array<string, mixed>  $payload
     * @return Option<NativeSubagentData>
     */
    public function reportOf(DriverRunHookCall $hookCall, array $payload): Option
    {
        return $this->run->nativeOf($payload)->map($this->dataOf(?, $hookCall->number));
    }

    /**
     * The message between the run's agent and a native child of it that the payload brought; none for any other
     * payload.
     *
     * @param  array<string, mixed>  $payload
     * @return Option<NativeSubagentMessageData>
     */
    public function messageOf(array $payload): Option
    {
        return $this->run->nativeMessageOf($payload)->map(
            fn (NativeSubagentMessage $sent): NativeSubagentMessageData => NativeSubagentMessageData::from([
                'key' => $this->run->nativeKeyOf($sent->child),
                'isByChild' => $sent->isByChild,
                'words' => $sent->words,
            ]),
        );
    }

    /**
     * The native child whose start or stop the call reports; none for any other call.
     *
     * @param  HookCall  $call
     * @return Option<NativeSubagentData>
     */
    public function reportIn(HookCall $call): Option
    {
        return $this->run->nativeOf($call->payload)->map($this->dataOf(...));
    }

    /**
     * The native child whose tool the call is about, as one that runs; none for a tool of the agent itself.
     *
     * @param  HookCall  $call
     * @return Option<NativeSubagentData>
     */
    public function atWorkIn(HookCall $call): Option
    {
        return Option::when($call->isNativeTool(), $call->payload)
            ->flatMap($this->run->hooks()->callingNativeOf(...))
            ->map(static fn (NativeSubagentIdentity $child): NativeSubagentSighting => new NativeSubagentSighting(
                $child->occurrence,
                $child->session,
                isStarted: true,
            ))
            ->map($this->dataOf(...));
    }

    /**
     * The driver's own ids of the native children of the run that started and did not stop yet.
     *
     * @return list<string>
     */
    public function runningIds(): array
    {
        $calls = $this->run->hookCalls()
            ->nativeStartsAndStopsNewestFirst()
            ->limit(self::NATIVE_EVENTS_LIMIT)
            ->get();

        $isRunningById = [];

        foreach ($calls->reverse() as $call) {
            foreach ($this->run->nativeOf($call->payload) as $seen) {
                $isRunningById[$seen->occurrence] = $seen->isStarted;
            }
        }

        $running = array_filter($isRunningById);
        $runningIds = [];

        foreach (array_keys($running) as $id) {
            $runningIds[] = (string) $id;
        }

        return $runningIds;
    }

    /**
     * What the run knows of the native child that was seen, with the number of the hook call that saw it: the newest
     * one unless another is given.
     */
    private function dataOf(NativeSubagentSighting $seen, int $sequence = 0): NativeSubagentData
    {
        $request = $this->requestOf($seen);

        return NativeSubagentData::from([
            'key' => $this->run->nativeKeyOf($seen->identity()),
            'name' => self::nameOf($seen, $request),
            'model' => $request->flatMap(
                static fn (DriverRunHookCall $request): Option => $request->askedModel(),
            ),
            'sessionDigest' => $seen->sessionDigest(),
            'occurrence' => $seen->occurrence,
            'sequence' => $sequence > 0 ? $sequence : $this->run->newestHookCallNumber(),
            'isStarted' => $seen->isStarted,
        ]);
    }

    /**
     * The name of the native child: what the tool that requested it says of its job, else the kind of child its driver
     * named.
     *
     * @param  NativeSubagentSighting  $seen
     * @param  Option<DriverRunHookCall>  $request
     * @return Option<string>
     */
    private static function nameOf(NativeSubagentSighting $seen, Option $request = new None()): Option
    {
        return $request
            ->flatMap(static fn (DriverRunHookCall $request): Option => $request->detail)
            ->map(Str::limit(?, self::NATIVE_NAME_LIMIT, ''))
            ->orElse($seen->name);
    }

    /**
     * The call of the tool that requested the native child that starts.
     *
     * @param  NativeSubagentSighting  $seen
     * @return Option<DriverRunHookCall>
     */
    private function requestOf(NativeSubagentSighting $seen): Option
    {
        if ($seen->isStarted) {
            return $this->run->turn()->onlyAwaitingNativeRequest();
        }

        return new None();
    }
}
