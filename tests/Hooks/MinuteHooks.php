<?php

declare(strict_types=1);

namespace Tests\Hooks;

use Illuminate\Support\Facades\DB;

/**
 * Which kinds of hooks a recording holds, and which of them never reached the journal in a play.
 */
final class MinuteHooks
{
    /**
     * What a play should bring in: the hooks of the agents that are played, and of those the journal starts itself.
     *
     * @param  list<array{actor: string, hooks: list<array{event: string}>}>  $agents  all agents of the recording
     * @param  list<array{actor: string, role: string}>  $started  those the journal starts itself
     * @param  int  $since
     * @return array{actors: list<string>, roles: list<string>, played: list<string>, started: list<string>, since: int}
     */
    public static function expected(array $agents, array $started, int $since): array
    {
        $startedIds = array_column($started, 'actor');
        $events = ['played' => [], 'started' => []];

        foreach ($agents as $agent) {
            $where = in_array($agent['actor'], $startedIds, true) ? 'started' : 'played';

            foreach ($agent['hooks'] as $hook) {
                $events[$where][$hook['event']] = $hook['event'];
            }
        }

        return [
            'actors' => array_values(array_diff(array_column($agents, 'actor'), $startedIds)),
            'roles' => array_column($started, 'role'),
            'played' => array_values($events['played']),
            'started' => array_values($events['started']),
            'since' => $since,
        ];
    }

    /**
     * The expected kinds of hooks that the journal holds none of.
     *
     * @param  array{actors: list<string>, roles: list<string>, played: list<string>, started: list<string>, since: int}  $expected
     * @return list<string>
     */
    public function missing(array $expected): array
    {
        $calls = static fn (): object => DB::table('driver_run_hook_calls as h')
            ->join('driver_runs as r', 'r.id', '=', 'h.driver_run_id')
            ->leftJoin('agents as a', 'a.actor_id', '=', 'r.actor_id')
            ->whereRaw('h.created_at >= to_timestamp(?)', [$expected['since']]);

        $came = [
            'played' => $calls()->whereIn('r.actor_id', $expected['actors']),
            'started' => $calls()->whereIn('a.role', $expected['roles'])
                ->whereRaw('a.created_at >= to_timestamp(?)', [$expected['since']]),
        ];

        $missing = [];

        foreach ($came as $where => $query) {
            foreach (array_diff($expected[$where], $query->distinct()->pluck('h.event')->all()) as $event) {
                $missing[] = "{$event}, of the agents that were {$where}";
            }
        }

        return $missing;
    }
}
