<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use Illuminate\Support\Collection;

/**
 * Pairs the tool requests of a run with their finishes by the id the driver gave each tool call: a request and a finish
 * are a pair only while the request is the one request of its tool with that id, the journal let it through, and the
 * run finished that id once. A missing, reused or older id leaves the result unknown.
 */
final readonly class ToolCallMatcher
{
    /**
     * @param  list<DriverRunHookCall>  $calls  the requests and finishes of the tool calls the driver gave these ids
     * @param  ProviderHookProtocol  $hooks  what reads the calls of that driver
     */
    public function __construct(private array $calls, private ProviderHookProtocol $hooks) {}

    /**
     * The request a finish of the tool with the driver's id answers; none when the two are no pair.
     *
     * @param  string  $toolName
     * @param  string  $driverCallId
     * @return Option<DriverRunHookCall>
     */
    public function requestOf(string $toolName, string $driverCallId): Option
    {
        if (! $this->isPaired($toolName, $driverCallId)) {
            return None::create();
        }

        return new Some($this->requestsOf($toolName, $driverCallId)[0]);
    }

    /**
     * The one request still waiting for its result.
     *
     * @param  string  $toolName
     * @param  string  $driverCallId
     * @return Option<DriverRunHookCall>
     */
    public function unreportedRequestOf(string $toolName, string $driverCallId): Option
    {
        $requests = $this->requestsOf($toolName, $driverCallId);

        if (count($requests) !== 1 || $this->finishesOf($toolName, $driverCallId) !== []) {
            return None::create();
        }

        $request = new Some($requests[0]);

        return $request->filter(static fn (DriverRunHookCall $call): bool => $call->isUnreportedRequest());
    }

    /**
     * The finish that answers the request; none while it runs, and when the two are no pair.
     *
     * @param  DriverRunHookCallResource  $request
     * @return Option<DriverRunHookCall>
     */
    public function finishOf(DriverRunHookCallResource $request): Option
    {
        foreach ($request->toolName as $toolName) {
            foreach ($request->driverCallId as $driverCallId) {
                if ($this->isPaired($toolName, $driverCallId)) {
                    return new Some($this->finishesOf($toolName, $driverCallId)[0]);
                }
            }
        }

        return None::create();
    }

    /**
     * Whether the tool's calls with the driver's id are one allowed request and one finish.
     */
    private function isPaired(string $toolName, string $driverCallId): bool
    {
        $requests = $this->requestsOf($toolName, $driverCallId);
        $finishes = $this->finishesOf($toolName, $driverCallId);

        return count($requests) === 1 && count($finishes) === 1 && $requests[0]->isAllowedRequest();
    }

    /**
     * The requests of the tool with the driver's id, allowed or refused.
     *
     * @param  string  $toolName
     * @param  string  $driverCallId
     * @return list<DriverRunHookCall>
     */
    private function requestsOf(string $toolName, string $driverCallId): array
    {
        return new Collection($this->callsOf($toolName, $driverCallId))->reject->isToolFinish()->values()->all();
    }

    /**
     * The finishes of the tool with the driver's id. Claude may tell of one failure twice, as a failed tool and as a
     * finished one: then only the failed one counts.
     *
     * @param  string  $toolName
     * @param  string  $driverCallId
     * @return list<DriverRunHookCall>
     */
    private function finishesOf(string $toolName, string $driverCallId): array
    {
        $calls = $this->callsOf($toolName, $driverCallId);
        $finishes = array_filter($calls, static fn (DriverRunHookCall $call): bool => $call->isToolFinish());

        if (count($finishes) < 2) {
            return array_values($finishes);
        }

        $failures = array_filter($finishes, $this->isFailure(...));

        if ($failures === []) {
            return array_values($finishes);
        }

        return array_values($failures);
    }

    /**
     * Whether the finish says the tool failed.
     */
    private function isFailure(DriverRunHookCall $finish): bool
    {
        return $this->hooks->toolUseOf($finish->payload)->hasFailed;
    }

    /**
     * The calls about the tool with the driver's id.
     *
     * @param  string  $toolName
     * @param  string  $driverCallId
     * @return list<DriverRunHookCall>
     */
    private function callsOf(string $toolName, string $driverCallId): array
    {
        $calls = [];

        foreach ($this->calls as $call) {
            if ($call->isForDriverCall($toolName, $driverCallId)) {
                $calls[] = $call;
            }
        }

        return $calls;
    }
}
