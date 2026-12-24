<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Data\NativeSubagentData;
use App\Engine\Drivers\Data\NativeSubagentMessageData;
use App\Engine\Drivers\Dto\NativeSubagentIdentity;
use App\Engine\Drivers\Dto\NativeSubagentMessage;
use App\Engine\Drivers\Dto\NativeSubagentSighting;
use App\Engine\Drivers\HookCall;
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
    private const int SUBAGENT_NAME_LIMIT = 120;

    /**
     * The most starts and stops of native children read to know which still run.
     */
    private const int SUBAGENT_EVENTS_LIMIT = 200;

    private function __construct(private DriverRun $run) {}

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
        return $this->run->nativeSubagentOf($payload)->map($this->dataOf(?, $hookCall->number));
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
        return $this->run->hooks()->subagentMessageOf($payload)->map(
            fn (NativeSubagentMessage $sent): NativeSubagentMessageData => NativeSubagentMessageData::from([
                'key' => $this->run->nativeSubagentKeyOf($sent->child),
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
        return $this->run->nativeSubagentOf($call->payload)->map($this->dataOf(...));
    }

    /**
     * The native child whose tool the call is about, as one that runs; none for a tool of the agent itself.
     *
     * @param  HookCall  $call
     * @return Option<NativeSubagentData>
     */
    public function atWorkIn(HookCall $call): Option
    {
        return Option::when($call->isSubagentTool(), $call->payload)
            ->flatMap($this->run->hooks()->callingSubagentOf(...))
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
            ->subagentStartsAndStopsNewestFirst()
            ->limit(self::SUBAGENT_EVENTS_LIMIT)
            ->get();
        $isRunningById = [];

        foreach ($calls->reverse() as $call) {
            foreach ($this->run->nativeSubagentOf($call->payload) as $seen) {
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
        return NativeSubagentData::from([
            'key' => $this->run->nativeSubagentKeyOf($seen->identity()),
            'name' => $this->nameOf($seen),
            'model' => $this->requestOf($seen)->flatMap(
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
     * @return Option<string>
     */
    private function nameOf(NativeSubagentSighting $seen): Option
    {
        return $this->requestOf($seen)
            ->flatMap(static fn (DriverRunHookCall $request): Option => $request->detail)
            ->map(Str::limit(?, self::SUBAGENT_NAME_LIMIT, ''))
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
            return $this->run->onlyAwaitingSubagentRequest();
        }

        return new None();
    }
}
