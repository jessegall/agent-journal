<?php

declare(strict_types=1);

namespace Tests\Hooks;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Controllers\Hooks\HookController;
use App\Http\Middleware\InertiaMiddleware;
use App\Models\User;
use Closure;
use Domain\Terminals\Models\TerminalChat;
use GuzzleHttp\Handler\CurlMultiHandler;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\Each;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Encryption\Encrypter;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Plays a recording of MinuteRecorder on a second journal with a copy of the database it was made in: each agent does what
 * it did, in its own order and with its own pauses, and sends its next request once the one before is answered. What their
 * machine sent comes at the same moments, and a page is asked for twice a second, as somebody would who works meanwhile.
 */
final class MinutePlayer
{
    /**
     * The front door of the second journal, as the containers beside it reach it.
     */
    private const string DOOR = 'http://web:54700';

    private const string TOOLS_ADDRESS = '/agent/mcp/v1';

    private const string JOURNAL_TOOL = 'mcp__journal__';

    private const string PROTOCOL = '2026-07-28';

    /**
     * What an agent on the machine of the user sends once itself, so not what its terminal sends all the time.
     */
    private const array OF_ONE_AGENT = ['/terminal/sessions/context-window', '/terminal/sessions/end', '/terminal/sessions/login'];

    /**
     * How long Claude Code waits before it subscribes again after a line that ended, doubled each time.
     */
    private const int SUBSCRIBES_AGAIN_AFTER = 1000;

    /**
     * How often a page is asked for, in milliseconds.
     */
    private const int BETWEEN_PAGES = 500;

    /**
     * After how many seconds a stream that does not end is let go.
     */
    private const int STREAM_SECONDS_LIMIT = 900;

    /**
     * How often it looks whether the agents that were started are done, in milliseconds.
     */
    private const int LOOK_MILLISECONDS = 250;

    /**
     * What differs in the answer to the same request each time: keys, ids, moments and other numbers.
     */
    private const array DIFFERS_EACH_TIME = ['/-played-\w{6}/', '/toolu_[0-9a-f]{32}/', '/[0-9a-zA-Z]{26,}/', '/\d+/'];

    /**
     * The milliseconds each kind of request took, in the order they were answered.
     *
     * @var array<string, list<int>>
     */
    private array $waits = [];

    /**
     * What each request was answered, by who sent it, its kind and its place among those.
     *
     * @var array<string, array{status: int, bytes: int, words: string}>
     */
    private array $answers = [];

    /**
     * How many of each kind each of them sent.
     *
     * @var array<string, int>
     */
    private array $sent = [];

    /**
     * The name of everybody who sends, by the key they send with.
     *
     * @var array<string, string>
     */
    private array $senders = [];

    /**
     * The token of the newest session of each played agent, by its actor.
     *
     * @var array<string, string>
     */
    private array $tokens = [];

    /**
     * How often each answer other than a good one came, by the kind and its status.
     *
     * @var array<string, int>
     */
    private array $refusals = [];

    /**
     * The key of the run of each agent that started others, by its actor.
     *
     * @var array<string, string>
     */
    private array $dispatcherTokens = [];

    private float $startedAt = 0.0;

    private int $seconds = 0;

    /**
     * Whether each does what it did as fast as the journal answers, in its order and without a pause, in place of at the
     * moments of the recording.
     */
    private bool $isStream = false;

    private int $lastId = 0;

    /**
     * One for all requests, or each would be waited for before the next one begins.
     */
    private readonly CurlMultiHandler $transfer;

    public function __construct(
        private readonly CommandBus $commands,
        private readonly CurrentActor $current,
        private readonly Factory $http,
        private readonly SessionManager $sessions,
        private readonly StatefulGuard $guard,
        private readonly Encrypter $encrypter,
    ) {
        $this->transfer = new CurlMultiHandler();
    }

    /**
     * Plays the recording and gives the milliseconds of each kind of request, what each was answered, the answers that were
     * refusals, and how long all of it took.
     *
     * @param  array<string, mixed>  $recording
     * @param  bool  $isStream
     * @return array{
     *     waits: array<string, list<int>>,
     *     answers: array<string, array{status: int, bytes: int, words: string}>,
     *     refusals: array<string, int>,
     *     took: int,
     *     expected: array{actors: list<string>, roles: list<string>, played: list<string>, started: list<string>, since: int},
     * }
     */
    public function play(array $recording, bool $isStream): array
    {
        $this->seconds = $isStream ? self::STREAM_SECONDS_LIMIT : $recording['seconds'];
        $this->isStream = $isStream;

        $user = User::query()->oldest()->firstOrFail();

        $this->current->actAs($user);

        // An agent the journal starts for real is not played beside it as well.
        $starts = $this->startsOf($recording);
        $startedIds = array_column($starts['agents'] ?? [], 'actor');

        $agents = $recording['agents'];
        $recording['agents'] = array_values(array_filter(
            $recording['agents'],
            static fn (array $agent): bool => ! in_array($agent['actor'], $startedIds, true),
        ));

        // Before the agents get runs of their own, of which some are in a terminal too.
        $key = $this->keyOfTerminal(array_column($recording['agents'], 'actor'));
        $tokens = array_map(fn (array $agent): string => $this->openRunOf($agent['actor']), $recording['agents']);

        foreach ($tokens as $number => $token) {
            $this->senders[$token] = 'agent '.($number + 1);
        }

        $cookie = $this->signIn($user);
        $dispatches = array_map($this->dispatchToPlay(...), $starts['dispatches'] ?? []);

        $this->startedAt = microtime(true);

        $played = [
            $this->playInOrder($dispatches, $this->startAgents(...)),
            ...array_map($this->playAgent(...), $recording['agents'], $tokens),
            ...$this->playBeside($recording, $cookie, $key),
        ];

        Each::of($played)->wait();

        $this->awaitStartedAgents($starts['agents'] ?? []);

        ksort($this->waits);

        return [
            'waits' => $this->waits,
            'answers' => $this->answers,
            'refusals' => $this->refusals,
            'took' => (int) round(1000 * (microtime(true) - $this->startedAt)),
            'expected' => MinuteHooks::expected($agents, $starts['agents'] ?? [], (int) floor($this->startedAt)),
        ];
    }

    /**
     * The starts of the recording this journal does itself: those in containers, when it has a Docker for agents.
     *
     * @param  array<string, mixed>  $recording
     * @return array{dispatches?: list<array<string, mixed>>, agents?: list<array<string, mixed>>}
     */
    private function startsOf(array $recording): array
    {
        if (! isset($recording['starts']) || getenv('HOOKS_STARTS') !== 'true') {
            return [];
        }

        $agents = array_filter($recording['starts']['agents'], static fn (array $agent): bool => $agent['isInContainer']);
        $actorIds = array_column($agents, 'actor', 'role');

        return [
            'agents' => array_values($agents),
            'dispatches' => array_map(static fn (array $dispatch): array => [
                ...$dispatch,
                'input' => [
                    ...$dispatch['input'],
                    'jobs' => self::jobsToPlay($dispatch['input']['jobs'], $actorIds),
                ],
            ], $recording['starts']['dispatches']),
        ];
    }

    /**
     * The jobs of the agents that are started here, each with the line by which its container finds what it did. A key or a
     * task belongs to one agent, which is the recorded one.
     *
     * @param  list<array<string, mixed>>  $jobs
     * @param  array<string, string>  $actorIds  the recorded agents by their role
     * @return list<array<string, mixed>>
     */
    private static function jobsToPlay(array $jobs, array $actorIds): array
    {
        $played = [];

        foreach ($jobs as $job) {
            if (! isset($actorIds[$job['role']])) {
                continue;
            }

            $played[] = [
                ...Arr::except($job, ['task']),
                'requestKey' => 'played-'.Str::random(12),
                'work' => "[recorded:{$actorIds[$job['role']]}]

{$job['work']}",
            ];
        }

        return $played;
    }

    /**
     * The call that started agents, with the key of a new run of the agent that made it: one run for all its calls, as
     * another one would end it.
     *
     * @param  array{actor: string, at: int, input: array<string, mixed>}  $dispatch
     * @return array{actor: string, token: string, at: int, input: array<string, mixed>}
     */
    private function dispatchToPlay(array $dispatch): array
    {
        return [
            ...$dispatch,
            'token' => $this->dispatcherTokens[$dispatch['actor']] ??= $this->openRunOf($dispatch['actor']),
        ];
    }

    /**
     * Has the journal start the agents of one call, as the agent did that made it.
     *
     * @param  array{actor: string, token: string, at: int, input: array<string, mixed>}  $dispatch
     */
    private function startAgents(array $dispatch): PromiseInterface
    {
        if ($dispatch['input']['jobs'] === []) {
            return Create::promiseFor(null);
        }

        return $this->ask($dispatch['token'], 'tools/call', [
            'name' => 'agents_dispatch_many',
            'arguments' => $dispatch['input'],
        ], $dispatch['at'])->then(static function (mixed $answer): void {
            $said = $answer instanceof Response ? $answer->status().' '.substr($answer->body(), 0, 1500) : 'no answer';

            fwrite(STDERR, $said.PHP_EOL);
        });
    }

    /**
     * Stays until each agent the journal started did all its recorded one did, and notes how long its start took: from the
     * moment it was made to its first hook. One whose start failed is counted as refused, with the reason.
     *
     * @param  list<array{role: string, actor: string}>  $agents
     */
    private function awaitStartedAgents(array $agents): void
    {
        $left = array_column($agents, 'role');

        Sleep::for(self::LOOK_MILLISECONDS)->milliseconds()->while(function () use (&$left): bool {
            foreach ($left === [] ? [] : $this->endedAmong($left) as $role => $took) {
                $this->waits['start    '.Str::before($role, ',')][] = $took;

                $left = array_values(array_diff($left, [$role]));
            }

            foreach ($left === [] ? [] : $this->failedAmong($left) as $role => $reason) {
                $this->countRefusal('start    '.Str::before($role, ','), $reason);

                $left = array_values(array_diff($left, [$role]));
            }

            return $left !== [] && ! $this->isOverIn(0);
        });

        foreach ($left as $role) {
            $this->countRefusal('start    '.Str::before($role, ','), 'never done');
        }
    }

    /**
     * The played agents of the roles whose turn is over, each with the milliseconds its start took.
     *
     * @param  list<string>  $roles
     * @return array<string, int>
     */
    private function endedAmong(array $roles): array
    {
        $places = implode(', ', array_fill(0, count($roles), '?'));

        $rows = DB::select(<<<SQL
            select a.role, (extract(epoch from min(h.created_at) - a.created_at) * 1000)::int as took
            from agents a
            join driver_runs r on r.actor_id = a.actor_id
            join driver_run_hook_calls h on h.driver_run_id = r.id
            where a.created_at >= to_timestamp(?) and a.role in ({$places})
            group by a.id
            having bool_or(h.event = 'Stop') and not bool_or(r.is_in_turn)
            SQL, [floor($this->startedAt), ...$roles]);

        return array_column($rows, 'took', 'role');
    }

    /**
     * The played agents of the roles that never came to work, each with what the journal says of it.
     *
     * @param  list<string>  $roles
     * @return array<string, string>
     */
    private function failedAmong(array $roles): array
    {
        $places = implode(', ', array_fill(0, count($roles), '?'));

        $rows = DB::select(<<<SQL
            select a.role, coalesce((
                select left(m.body, 120) from messages m where m.actor_id = a.actor_id order by m.id desc limit 1
            ), 'started nothing') as reason
            from agents a
            join agent_starts s on s.actor_id = a.actor_id and s.status = 'finished'
            where a.created_at >= to_timestamp(?) and a.role in ({$places})
                and not exists (select 1 from driver_runs r where r.actor_id = a.actor_id)
            SQL, [floor($this->startedAt), ...$roles]);

        return array_column($rows, 'reason', 'role');
    }

    /**
     * A key of the terminal of the user that stayed open, which asks for its work all the time; none of the agents played.
     *
     * @param  list<string>  $playedIds
     * @return string
     */
    #[WritesRecords('a terminal that stayed open in a copy of a database in which every run has ended')]
    private function keyOfTerminal(array $playedIds): string
    {
        $token = Str::random(40);

        // In the copy of the database every run has ended.
        $run = DriverRun::query()->where('type', DriverRunType::Terminal)->whereNotIn('actor_id', $playedIds)
            ->newestFirst()->firstOrFail();

        $run->forceFill(['token_hash' => DriverRun::hashOf($token), 'is_ended' => false])->save();

        // Else the round of every minute may end the run before its first sign.
        TerminalChat::query()->where('driver_run_id', $run->id)->toBase()
            ->update(['connected_until' => now()->addHour()]);

        return $token;
    }

    /**
     * What the machine and the open pages sent beside the agents: one after another in a stream, else each at its moment
     * with a look at a page in between.
     *
     * @param  array<string, mixed>  $recording
     * @return list<PromiseInterface>
     */
    private function playBeside(array $recording, string $cookie, string $key): array
    {
        $pages = $recording['pages'] ?? [];
        $openPage = fn (array $page): PromiseInterface => $this->openChat($page, $cookie);

        $isOfTerminal = static fn (array $sent): bool => ! in_array($sent['path'], self::OF_ONE_AGENT, true);
        $machine = array_values(array_filter($recording['machine'], $isOfTerminal));
        $sendOfMachine = fn (array $sent): PromiseInterface => $this->sendOfMachine($sent, $key);

        if ($this->isStream) {
            return [
                $this->playInOrder($machine, $sendOfMachine),
                $this->playInOrder($pages, $openPage),
            ];
        }

        return [
            ...array_map($sendOfMachine, $machine),
            ...array_map($openPage, $pages),
            ...array_map($this->askPage(...), range(0, $this->seconds * 1000 - 1, self::BETWEEN_PAGES)),
        ];
    }

    /**
     * Sends each once the one before it is answered.
     *
     * @param  list<array<string, mixed>>  $items
     * @param  Closure(array<string, mixed>): PromiseInterface  $send
     */
    private function playInOrder(array $items, Closure $send): PromiseInterface
    {
        $item = array_shift($items);

        if ($item === null) {
            return Create::promiseFor(null);
        }

        return $send($item)->then(fn (): PromiseInterface => $this->playInOrder($items, $send));
    }

    /**
     * A new run of the agent on the chat it worked in, and its token.
     */
    private function openRunOf(string $actorId): string
    {
        $newest = DriverRun::query()->where('actor_id', $actorId)->latest()->firstOrFail();
        $token = Str::random(40);

        $this->commands->dispatch(new CreateDriverRunCommand(
            $actorId,
            Str::afterLast($newest->subject, ':'),
            DriverRun::hashOf($token),
            $newest->driver,
            $newest->type,
            workingFolder: new Some('/projects/current'),
            executionHost: $newest->execution_host,
        ));

        return $token;
    }

    /**
     * Sends every hook of the agent in its order, each once the one before it is answered, with what the journal does for
     * it in between.
     *
     * @param  array{actor: string, driver: string, hooks: list<array<string, mixed>>}  $agent
     */
    private function playAgent(array $agent, string $token): PromiseInterface
    {
        $door = str_starts_with($agent['driver'], 'codex') ? '/hooks/codex' : '/hooks/claude';

        $this->tokens[$agent['actor']] = $token;

        return $this->playInOrder(
            $agent['hooks'],
            fn (array $hook): PromiseInterface => $this->playHook($hook, $this->tokenFor($hook, $agent['actor']), $door),
        );
    }

    /**
     * The token the agent sends the hook with: a session that is taken up again is a run of its own, as the one before
     * it has ended.
     *
     * @param  array{event: string}  $hook
     * @param  string  $actorId
     * @return string
     */
    private function tokenFor(array $hook, string $actorId): string
    {
        if ($hook['event'] === 'SessionResume') {
            $token = $this->openRunOf($actorId);

            $this->senders[$token] = $this->senders[$this->tokens[$actorId]] ?? 'an agent';
            $this->tokens[$actorId] = $token;
        }

        return $this->tokens[$actorId];
    }

    /**
     * Sends the hook, and then what follows on it: a session that starts connects to the tools of the journal, and a tool of
     * the journal is called.
     *
     * @param  array{event: string, pause: int, payload: array<string, mixed>}  $hook
     */
    private function playHook(array $hook, string $token, string $door): PromiseInterface
    {
        $fields = [
            ...$hook['payload'],
            'session_id' => substr($token, 0, 32),
        ];

        // An input without a value is an object, which a list without one would not be.
        if (($fields['tool_input'] ?? null) === []) {
            $fields['tool_input'] = (object) [];
        }

        // A call is stored once, so here it has an id of its own that its later hook names too.
        if (isset($fields['tool_use_id'])) {
            $fields['tool_use_id'] = 'toolu_'.md5($token.$fields['tool_use_id']);
        }

        $sent = $this->sendHook($token, $hook['event'], $fields, $door, $hook['pause']);

        if ($hook['event'] === 'SessionStart') {
            return $sent->then(fn (): PromiseInterface => $this->connect($token, 0));
        }

        if ($hook['event'] !== 'PreToolUse') {
            return $sent;
        }

        $name = Str::after((string) $fields['tool_name'], self::JOURNAL_TOOL);
        $isOfJournal = $name !== $fields['tool_name'];

        return $sent->then(fn (mixed $answer): PromiseInterface => $this->readAskedSkills($token, $answer)
            ->then(fn (): PromiseInterface => $isOfJournal
                ? $this->callTool($token, $name, (array) $fields['tool_input'])
                : $this->reportParts($token, $answer)));
    }

    /**
     * Reads the skills the answer asks for, as an agent does that gets no tool before it did. A recording never holds
     * that for a skill the version it was made on did not ask for.
     */
    private function readAskedSkills(string $token, mixed $answer): PromiseInterface
    {
        $words = $answer instanceof Response ? $answer->body() : '';

        if (preg_match('/skills_read[^:]*: ([0-9a-z]{26}(?:, [0-9a-z]{26})*)/', $words, $found) !== 1) {
            return Create::promiseFor(null);
        }

        return $this->callTool($token, 'skills_read', ['skill' => explode(', ', $found[1])]);
    }

    /**
     * Asks what the server has, and then for its prompts and its resources when it names them, as Claude Code does.
     */
    private function connect(string $token, int $delay): PromiseInterface
    {
        return $this->ask($token, 'server/discover', [], $delay)->then(function (mixed $answer) use ($token): PromiseInterface {
            $offers = $answer instanceof Response ? array_keys($answer->json('result.capabilities') ?? []) : [];
            $lists = array_intersect(['prompts', 'resources'], $offers);

            return Each::of([
                ...array_map(fn (string $list): PromiseInterface => $this->ask($token, "{$list}/list"), $lists),
                $this->subscribe($token, 0),
            ]);
        });
    }

    /**
     * Reads the tools and keeps a line open for their changes. When it ends, both are done again a while later.
     */
    private function subscribe(string $token, int $delay): PromiseInterface
    {
        $list = $this->ask($token, 'tools/list', [], $delay);

        // A line that is kept open would never let a stream end.
        if ($this->isStream) {
            return $list;
        }

        return $list
            ->then(fn (): PromiseInterface => $this->ask($token, 'subscriptions/listen', [
                'notifications' => ['toolsListChanged' => true],
            ]))
            ->then(function () use ($token, $delay): PromiseInterface {
                $again = max(self::SUBSCRIBES_AGAIN_AFTER, 2 * $delay);

                if ($this->isOverIn($again)) {
                    return Create::promiseFor(null);
                }

                return $this->subscribe($token, $again);
            });
    }

    /**
     * Calls a tool of the journal. A key that names a job once is another one here, or the journal gives back what it did
     * for the agent itself.
     *
     * @param  array<string, mixed>  $arguments
     */
    private function callTool(string $token, string $name, array $arguments): PromiseInterface
    {
        if (isset($arguments['requestKey'])) {
            $arguments['requestKey'] .= '-played-'.Str::random(6);
        }

        return $this->ask($token, 'tools/call', [
            'name' => $name,
            'arguments' => (object) $arguments,
        ]);
    }

    /**
     * Sends the report of each part of a shell line the journal had run in its wrapper: that it began, and that it ended.
     */
    private function reportParts(string $token, mixed $answer): PromiseInterface
    {
        $printed = $answer instanceof Response ? (string) $answer->json('stdout') : '';

        preg_match_all('/journal-command-executor ([0-9a-z]{26})/', $printed, $found);

        $runs = array_map(static fn (string $segment): array => [
            'segment' => $segment,
            'startedAt' => microtime(true),
        ], array_values(array_unique($found[1])));

        if ($runs === []) {
            return Create::promiseFor(null);
        }

        $ended = array_map(static fn (array $run): array => [
            ...$run,
            'stoppedAt' => $run['startedAt'] + 0.1,
            'exitCode' => 0,
        ], $runs);

        $report = fn (array $parts): PromiseInterface => $this->send(
            'machine  /shell-segments/line',
            $this->as($token)->withBody(json_encode(['runs' => $parts], JSON_THROW_ON_ERROR)),
            '/shell-segments/line',
        );

        return $report($runs)->then(static fn (): PromiseInterface => $report($ended));
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function sendHook(
        string $token,
        string $event,
        array $fields,
        string $door,
        int $delay = 0,
    ): PromiseInterface {
        $request = $this->as($token)
            ->withHeaders([
                HookController::KEY_HEADER => (string) Str::ulid(),
                HookController::EVENT_HEADER => $event,
            ])
            ->withBody(json_encode($fields, JSON_THROW_ON_ERROR));

        return $this->send("hook     {$event}", $request, $door, $delay, sender: $this->senders[$token] ?? 'an agent');
    }

    /**
     * Sends a request of the protocol Claude Code speaks with the server of the tools.
     *
     * @param  array<string, mixed>  $parameters
     */
    private function ask(string $token, string $method, array $parameters = [], int $delay = 0): PromiseInterface
    {
        $body = [
            'jsonrpc' => '2.0',
            'id' => ++$this->lastId,
            'method' => $method,
            'params' => [
                ...$parameters,
                '_meta' => [
                    'io.modelcontextprotocol/protocolVersion' => self::PROTOCOL,
                    'io.modelcontextprotocol/clientInfo' => [
                        'name' => 'claude-code',
                        'version' => '2.1.358',
                    ],
                    'io.modelcontextprotocol/clientCapabilities' => (object) [],
                ],
            ],
        ];

        $name = $parameters['name'] ?? '';

        $request = $this->as($token)
            ->accept('application/json, text/event-stream')
            ->withHeaders(array_filter([
                'Mcp-Method' => $method,
                'Mcp-Name' => $name,
                'Mcp-Protocol-Version' => self::PROTOCOL,
            ]))
            ->withBody(json_encode($body, JSON_THROW_ON_ERROR));

        return $this->send(
            trim("journal  {$method} {$name}"),
            $request,
            self::TOOLS_ADDRESS,
            $delay,
            sender: $this->senders[$token] ?? 'an agent',
        );
    }

    /**
     * Sends what the machine of the user sent, with the headers it sent.
     *
     * @param  array{at: int, method: string, path: string, length: int, headers?: array<string, string>}  $sent
     */
    private function sendOfMachine(array $sent, string $key): PromiseInterface
    {
        return $this->send(
            'machine  '.Str::before($sent['path'], '?'),
            $this->as($key)->withHeaders($sent['headers'] ?? []),
            $sent['path'],
            $sent['at'],
            $sent['method'],
        );
    }

    /**
     * Asks for a page as somebody at the journal would, at this moment.
     */
    private function askPage(int $at): PromiseInterface
    {
        return $this->send('page     /login', $this->http->createPendingRequest(), '/login', $at, 'GET');
    }

    /**
     * Loads the values of an open chat again that the browser of the user asked for at that moment.
     *
     * @param  array{at: int, path: string, headers: array<string, string>}  $page
     */
    private function openChat(array $page, string $cookie): PromiseInterface
    {
        $request = $this->http->createPendingRequest()->withHeaders([
            ...$page['headers'],
            'X-Inertia-Version' => (string) app(InertiaMiddleware::class)->version(request()),
            'Cookie' => $cookie,
        ]);

        return $this->send('page     an open chat', $request, $page['path'], $page['at'], 'GET');
    }

    /**
     * Signs the user in as a browser would and gives the cookie of that session.
     */
    private function signIn(User $user): string
    {
        $session = $this->sessions->driver();

        $session->start();
        $session->put($this->guard->getName(), $user->getAuthIdentifier());
        $session->put('password_hash_web', $this->guard->hashPasswordForCookie($user->getAuthPassword()));
        $session->save();

        $name = $session->getName();
        $value = CookieValuePrefix::create($name, $this->encrypter->getKey()).$session->getId();

        return $name.'='.rawurlencode($this->encrypter->encrypt($value, false));
    }

    private function as(string $token): PendingRequest
    {
        return $this->http->createPendingRequest()->withToken($token);
    }

    /**
     * Sends the request after the delay and notes how long its answer took. One that is still open at the end, such as a
     * line that is kept, is let go and not counted.
     */
    private function send(
        string $kind,
        PendingRequest $request,
        string $path,
        int $delay = 0,
        string $method = 'POST',
        string $sender = 'the machine',
    ): PromiseInterface {
        $left = $this->seconds + 20 - (microtime(true) - $this->startedAt) - $delay / 1000;
        $isLine = str_contains($kind, 'subscriptions/listen');
        $place = $this->placeOf($sender, $kind);

        return $request->setHandler($this->transfer)->async()
            ->timeout((int) max(1, $isLine ? $left - 20 : $left))
            ->withOptions(['delay' => $this->isStream ? 0 : $delay])
            ->send($method, self::DOOR.$path)
            ->buildPromise()
            ->then(function (mixed $answer) use ($kind, $isLine, $place): mixed {
                if (! $answer instanceof Response) {
                    $this->countRefusal($kind, $isLine ? 'kept open' : 'no answer');

                    return $answer;
                }

                $this->waits[$kind][] = (int) round(1000 * ($answer->handlerStats()['total_time'] ?? 0));
                $this->answers[$place] = self::factsOf($answer);

                if ($answer->status() >= 400) {
                    $this->countRefusal($kind, (string) $answer->status());
                }

                return $answer;
            });
    }

    /**
     * Which request it is, so the same one is found again in another play: each sends its own in one order.
     */
    private function placeOf(string $sender, string $kind): string
    {
        $name = $sender.', '.preg_replace(['/ {2,}/', '/[0-9a-z]{26,}/'], [' ', '#'], $kind);

        $this->sent[$name] = ($this->sent[$name] ?? 0) + 1;

        return "{$name}, {$this->sent[$name]}";
    }

    /**
     * The status and the size of the answer, and a digest of its words without what differs in every play.
     *
     * @return array{status: int, bytes: int, words: string}
     */
    private static function factsOf(Response $answer): array
    {
        $words = preg_replace(self::DIFFERS_EACH_TIME, '#', $answer->body());

        return [
            'status' => $answer->status(),
            'bytes' => strlen($answer->body()),
            'words' => substr(hash('sha256', (string) $words), 0, 16),
        ];
    }

    private function countRefusal(string $kind, string $answer): void
    {
        $refusal = "{$kind}: {$answer}";

        $this->refusals[$refusal] = ($this->refusals[$refusal] ?? 0) + 1;
    }

    /**
     * Whether the recording is over after so many milliseconds more.
     */
    private function isOverIn(int $milliseconds): bool
    {
        return microtime(true) - $this->startedAt + $milliseconds / 1000 >= $this->seconds;
    }
}
