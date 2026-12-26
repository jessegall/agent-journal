<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\Subagents\NativeSubagentIdentity;
use App\Engine\Options\Option;

/**
 * A recorded run in which a provider's agent worked with native children: its hook calls, the requests its children and
 * it made to a tool of the journal, and what the provider said of the launches, in the order they came.
 */
final readonly class RecordedDelegation
{
    /**
     * @param  list<array<string, array<string, mixed>>>  $events
     */
    private function __construct(private array $events) {}

    /**
     * The named run of the provider's recording.
     */
    public static function named(string $provider, string $run): self
    {
        $path = base_path("tests/Recordings/Hooks/{$provider}-native-delegation.json");
        $recording = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        return new self($recording['runs'][$run]);
    }

    /**
     * The hook calls and the requests to a tool of the journal in the order they came, until the one that is the given
     * number of requests.
     *
     * @param  int  $requests
     * @return list<array<string, array<string, mixed>>>
     */
    public function eventsUntilRequest(int $requests): array
    {
        $events = [];

        foreach ($this->events as $event) {
            if (array_key_exists('provider', $event)) {
                continue;
            }

            $events[] = $event;
            $requests -= array_key_exists('mcp', $event) ? 1 : 0;

            if ($requests === 0) {
                break;
            }
        }

        return $events;
    }

    /**
     * The hook calls of the event, or all of them.
     *
     * @param  string  $event
     * @param  string  $tool
     * @return list<array<string, mixed>>
     */
    public function hooks(string $event = '', string $tool = ''): array
    {
        $hooks = array_column($this->events, 'hook');

        return array_values(array_filter(
            $hooks,
            static fn (array $hook): bool => ($event === '' || $hook['hook_event_name'] === $event)
                && ($tool === '' || ($hook['tool_name'] ?? '') === $tool),
        ));
    }

    /**
     * What the provider said of the launches.
     *
     * @return list<array<string, mixed>>
     */
    public function launches(): array
    {
        return array_column($this->events, 'provider');
    }

    /**
     * What the provider sent beside each request to a tool of the journal.
     *
     * @return list<array<string, mixed>>
     */
    public function requestMetas(): array
    {
        return array_column(array_column($this->events, 'mcp'), '_meta');
    }

    /**
     * Who made each request to a tool of the journal, by what the hook call allowed before it says: the id of the
     * native child, or an empty text for the agent itself. A request that names no such hook call is missing.
     *
     * @param  ProviderHookProtocol  $hooks
     * @return list<string>
     */
    public function callersOfRequests(ProviderHookProtocol $hooks): array
    {
        $allowed = [];
        $callers = [];

        foreach ($this->events as $event) {
            if (($event['hook']['hook_event_name'] ?? '') === 'PreToolUse') {
                $allowed[$event['hook']['tool_use_id']] = $event['hook'];
            }

            foreach (Option::fromArraysValue($event, 'mcp') as $request) {
                $request = $hooks->toolCallIdOf($request['_meta'])
                    ->flatMap(static fn (string $id): Option => Option::fromArraysValue($allowed, $id));

                foreach ($request as $payload) {
                    $callers[] = $hooks->callingNativeOf($payload)
                        ->map(static fn (NativeSubagentIdentity $child): string => $child->occurrence)
                        ->getOrElse('');
                }
            }
        }

        return $callers;
    }
}
