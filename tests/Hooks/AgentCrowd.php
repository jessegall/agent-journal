<?php

declare(strict_types=1);

namespace Tests\Hooks;

use App\Drivers\Claude\PrintDriver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Controllers\Hooks\HookController;
use App\Models\User;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use GuzzleHttp\Handler\CurlMultiHandler;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\Each;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;
use Throwable;

/**
 * Several played agents at work beside each other, each with an account, a chat and a run of its own, and how long each
 * waited for the answers to its hooks.
 */
final class AgentCrowd
{
    /**
     * The front door of the second journal, as the containers beside it reach it.
     */
    private const string ADDRESS = 'http://web:54700/hooks/claude';

    /**
     * Where the shell reports the steps of a line.
     */
    private const string STEPS_ADDRESS = 'http://web:54700/shell-segments/line';

    /**
     * Where the web server of this container gives its counts.
     */
    private const string COUNTS = 'http://127.0.0.1:2019/metrics';

    /**
     * What is looked at each second: the threads at work, all there are, and the requests that wait for one.
     */
    private const array THREAD_COUNTS = [
        'busy threads' => 'frankenphp_busy_workers',
        'all threads' => 'frankenphp_total_workers',
        'waiting for a thread' => 'frankenphp_worker_queue_depth',
    ];

    /**
     * The answers of a front door whose app is not there, after which the hook script sends the hook again, as after no
     * answer at all.
     */
    private const array ABSENCES = [0, 502, 503, 504];

    /**
     * How often a hook is sent again, a second after the last time, as the hook script does.
     */
    private const int MOST_REPEATS = 55;

    /**
     * The seconds between two messages to every agent, and the word each starts with.
     */
    private const int BETWEEN_MESSAGES = 7;

    private const string MESSAGE_WORD = 'Trial-';

    /**
     * How many of the newest runs are read to find the agents that worked last.
     */
    private const int RUNS_READ = 400;

    /**
     * @var list<PlayedAgent>
     */
    private array $agents = [];

    /**
     * The waits in milliseconds, by the sort of hook.
     *
     * @var array<string, list<float>>
     */
    private array $waits = [];

    /**
     * How often each status other than 200 was the answer.
     *
     * @var array<int, int>
     */
    private array $refusals = [];

    /**
     * How many different hooks were sent, how often one was sent again, and how many never got an answer.
     */
    private int $sent = 0;

    private int $repeats = 0;

    private int $lost = 0;

    /**
     * How often each message stood in an answer, by its text and the agent.
     *
     * @var array<string, int>
     */
    private array $messages = [];

    /**
     * What was counted of the threads, by its name.
     *
     * @var array<string, list<int>>
     */
    private array $threads = [];

    private float $endsAt = 0.0;

    /**
     * How long the agents worked.
     */
    private float $seconds = 0.0;

    /**
     * Whether the agents make no pause between their hooks.
     */
    private bool $isRushing = false;

    /**
     * One for all agents, or each would be waited for before the next one begins.
     */
    private readonly CurlMultiHandler $transfer;

    public function __construct(
        private readonly CommandBus $commands,
        private readonly CurrentActor $current,
        private readonly AccountProviderRegistry $providers,
        private readonly Factory $http,
    ) {
        $this->transfer = new CurlMultiHandler();
    }

    /**
     * Makes the agents, with a new user whose agents they are, and gives them.
     *
     * @param  int  $count
     * @param  int  $seed
     * @return list<PlayedAgent>
     */
    public function gather(int $count, int $seed): array
    {
        $user = new User();

        $user->name = 'Ada';
        $user->email = Str::ulid()->toBase32().'@example.com';
        $user->password = Str::random(32);

        $user->save();

        $this->current->actAs($user);

        $accountId = strtolower((string) Str::ulid());
        $data = CreateLocalAccountData::new($this->providers->ofDriver(PrintDriver::class));

        $this->commands->dispatch(new CreateLocalAccountCommand($accountId, $data));

        for ($number = 1; $number <= $count; $number++) {
            $this->agents[] = $this->newAgent($user, $accountId, $number, $seed);
        }

        return $this->agents;
    }

    /**
     * Takes the agents of Claude that worked last in a journal whose database was copied, each with a new run on the
     * chat it worked in.
     */
    public function gatherKnown(int $count, int $seed): void
    {
        $this->current->actAs(User::query()->oldest()->firstOrFail());

        $newest = DriverRun::query()->where('driver', 'like', 'claude.%')->latest()->limit(self::RUNS_READ)->get();

        foreach ($newest->unique('actor_id')->take($count)->values() as $place => $run) {
            $token = Str::random(40);
            $inboxId = Str::afterLast($run->subject, ':');

            $this->commands->dispatch(new CreateDriverRunCommand(
                $run->actor_id,
                $inboxId,
                DriverRun::hashOf($token),
                PrintDriver::class,
                workingFolder: new Some('/projects/current'),
            ));

            $this->agents[] = new PlayedAgent($token, $seed * 1000 + $place, new Some($inboxId));
        }
    }

    /**
     * Has every agent work for so many seconds, after an opening that is not counted.
     */
    public function work(int $seconds, bool $isRushing = false, bool $getsMessages = false): void
    {
        $this->isRushing = $isRushing;

        Each::of(array_map($this->open(...), $this->agents))->wait();

        $this->waits = [];
        $this->refusals = [];

        $startedAt = microtime(true);

        $this->endsAt = $startedAt + $seconds;

        $talk = $getsMessages ? $this->talk(1) : Create::promiseFor(null);

        Each::of([$this->watchThreads(), $talk, ...array_map($this->goOn(...), $this->agents)])->wait();

        $this->seconds = microtime(true) - $startedAt;
    }

    /**
     * One line for each sort of hook: how many, the middle wait, that of the slowest twentieth, and the longest.
     */
    public function report(): string
    {
        $lines = [sprintf('%-40s %7s %7s %7s %7s %7s', 'hook', 'count', 'mean', 'middle', '95%', 'longest')];

        ksort($this->waits);

        foreach ($this->waits as $sort => $waits) {
            sort($waits);

            $lines[] = sprintf(
                '%-40s %7d %7d %7d %7d %7d',
                $sort,
                count($waits),
                array_sum($waits) / count($waits),
                $waits[intdiv(count($waits), 2)],
                $waits[(int) floor((count($waits) - 1) * 0.95)],
                $waits[count($waits) - 1],
            );
        }

        $finished = array_sum(array_map(count(...), $this->waits));

        $lines[] = sprintf('%-40s %7.1f', 'hooks a second', $finished / $this->seconds);

        foreach ($this->threads as $name => $counts) {
            $average = array_sum($counts) / count($counts);
            $most = max([0, ...$counts]);

            $lines[] = sprintf('%-40s %7s %7.1f %7s %7s %7d', $name, '', $average, '', '', $most);
        }

        foreach ($this->refusals as $status => $count) {
            $lines[] = "answered {$status}: {$count}";
        }

        $lines[] = "different hooks: {$this->sent}, sent again: {$this->repeats}, never answered: {$this->lost}";

        if ($this->messages !== []) {
            $counts = array_count_values($this->messages);

            ksort($counts);

            $lines[] = 'messages by how often an agent got them: '.json_encode($counts, JSON_THROW_ON_ERROR);
        }

        return implode("\n", $lines)."\n";
    }

    private function newAgent(User $user, string $accountId, int $number, int $seed): PlayedAgent
    {
        $data = CreateAgentData::new(driver: PrintDriver::class, model: 'haiku', effort: 'low', name: "Played {$number}");
        $agent = $this->commands->dispatch(new CreateAgentCommand($accountId, $data));
        $memberIds = [$user->actorId(), $agent->actorId];
        $inbox = $this->commands->dispatch(new CreateInboxCommand(CreateInboxData::new("Trial {$number}"), $memberIds));
        $token = Str::random(40);

        $this->commands->dispatch(new CreateDriverRunCommand(
            $agent->actorId,
            $inbox->id,
            DriverRun::hashOf($token),
            PrintDriver::class,
            workingFolder: new Some('/projects/current'),
        ));

        return new PlayedAgent($token, $seed * 1000 + $number, new Some($inbox->id));
    }

    /**
     * Sends what the agent sends before its work, one after the other.
     */
    private function open(PlayedAgent $agent): PromiseInterface
    {
        return array_reduce(
            $agent->opening(),
            fn (PromiseInterface $before, array $hook): PromiseInterface => $before->then(
                fn (): PromiseInterface => $this->send($agent, $hook, 0),
            ),
            Create::promiseFor(null),
        );
    }

    /**
     * Sends the next hook of the agent after its pause, and so on until the time is over.
     */
    private function goOn(PlayedAgent $agent): PromiseInterface
    {
        if (microtime(true) >= $this->endsAt) {
            return Create::promiseFor(null);
        }

        $pause = $this->isRushing ? 0 : $agent->pause();

        return $this->send($agent, $agent->nextHook(), $pause)->then(fn (): PromiseInterface => $this->goOn($agent));
    }

    /**
     * Sends every agent a message now and then, the last long enough before the end for the agent to get it.
     */
    private function talk(int $round): PromiseInterface
    {
        if (microtime(true) >= $this->endsAt - 2 * self::BETWEEN_MESSAGES) {
            return Create::promiseFor(null);
        }

        return $this->http->setHandler($this->transfer)->async()->withOptions([
            'delay' => self::BETWEEN_MESSAGES * 1000,
        ])
            ->get(self::COUNTS)
            ->buildPromise()
            ->then(function () use ($round): PromiseInterface {
                foreach ($this->agents as $number => $agent) {
                    $word = self::MESSAGE_WORD."{$round}-{$number}";

                    if ($this->hasWritten($agent, $word)) {
                        $this->messages[$word] = 0;
                    }
                }

                return $this->talk($round + 1);
            });
    }

    /**
     * Writes the message in the chat of the agent, and says whether the journal took it.
     */
    private function hasWritten(PlayedAgent $agent, string $word): bool
    {
        try {
            $this->commands->dispatch(new CreateMessageCommand($agent->inboxId->get(), CreateMessageData::new("{$word}. Look at it.")));

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Looks each second how many threads are at work, until the time is over.
     */
    private function watchThreads(): PromiseInterface
    {
        if (microtime(true) >= $this->endsAt) {
            return Create::promiseFor(null);
        }

        return $this->http->setHandler($this->transfer)->async()->withOptions(['delay' => 1000])->get(self::COUNTS)->buildPromise()->then(
            function (mixed $response): PromiseInterface {
                $text = $response instanceof Response ? $response->body() : '';

                foreach (self::THREAD_COUNTS as $name => $count) {
                    if (preg_match("/^{$count}\S* (\d+)/m", $text, $found) === 1) {
                        $this->threads[$name][] = (int) $found[1];
                    }
                }

                return $this->watchThreads();
            },
        );
    }

    /**
     * @param  PlayedAgent  $agent
     * @param  array<string, mixed>  $hook
     * @param  int  $pause  in milliseconds
     * @return PromiseInterface
     */
    private function send(PlayedAgent $agent, array $hook, int $pause): PromiseInterface
    {
        $this->sent++;

        return $this->sendUnder((string) Str::ulid(), $agent, $hook, $pause);
    }

    /**
     * Sends the hook under the key, and again under the same one while nobody answers.
     *
     * @param  string  $key
     * @param  PlayedAgent  $agent
     * @param  array<string, mixed>  $hook
     * @param  int  $pause  in milliseconds
     * @param  int  $repeats  how often it was sent before
     * @return PromiseInterface
     */
    private function sendUnder(
        string $key,
        PlayedAgent $agent,
        array $hook,
        int $pause,
        int $repeats = 0,
    ): PromiseInterface {
        $sort = trim($hook['hook_event_name'].' '.($hook['tool_name'] ?? ''));

        return $this->http->setHandler($this->transfer)->async()
            ->timeout(60)
            ->withToken($agent->token)
            ->withHeaders([
                HookController::KEY_HEADER => $key,
                HookController::EVENT_HEADER => $hook['hook_event_name'],
            ])
            ->withOptions(['delay' => $pause])
            ->post(self::ADDRESS, $hook)
            ->buildPromise()
            ->then(function (mixed $response) use ($key, $agent, $hook, $repeats, $sort): PromiseInterface {
                $status = $response instanceof Response ? $response->status() : 0;

                if (! in_array($status, self::ABSENCES, true)) {
                    $this->note($sort, $response);

                    return $this->reportSteps($agent, $response);
                }

                if ($repeats >= self::MOST_REPEATS) {
                    $this->lost++;

                    return Create::promiseFor(null);
                }

                $this->repeats++;

                return $this->sendUnder($key, $agent, $hook, 1000, $repeats + 1);
            });
    }

    /**
     * Reports the steps of the shell line the answer wrapped, as the shell does: while they run, and once they ended.
     */
    private function reportSteps(PlayedAgent $agent, Response $response): PromiseInterface
    {
        preg_match_all('/journal-command-executor ([0-9a-z]{26})/', (string) $response->json('stdout'), $found);

        $startedAt = microtime(true);
        $running = [];
        $ended = [];

        foreach (array_unique($found[1]) as $segmentId) {
            $run = [
                'segment' => $segmentId,
                'startedAt' => $startedAt,
            ];

            $running[] = $run;

            $ended[] = [
                ...$run,
                'stoppedAt' => $startedAt + 0.1,
                'exitCode' => 0,
            ];
        }

        if ($running === []) {
            return Create::promiseFor(null);
        }

        return $this->sendSteps($agent, $running)->then(fn (): PromiseInterface => $this->sendSteps($agent, $ended));
    }

    /**
     * @param  PlayedAgent  $agent
     * @param  list<array<string, mixed>>  $runs
     * @return PromiseInterface
     */
    private function sendSteps(PlayedAgent $agent, array $runs): PromiseInterface
    {
        return $this->http->setHandler($this->transfer)->async()
            ->withToken($agent->token)
            ->post(self::STEPS_ADDRESS, ['runs' => $runs])
            ->buildPromise()
            ->then(fn (mixed $response): null => $this->note('steps of a line', $response));
    }

    private function note(string $sort, mixed $response): null
    {
        if (! $response instanceof Response || ! $response->successful()) {
            $status = $response instanceof Response ? $response->status() : 0;

            $this->refusals[$status] = ($this->refusals[$status] ?? 0) + 1;

            return null;
        }

        if ($response->noContent()) {
            $this->waits[$sort][] = $response->transferStats->getTransferTime() * 1000;

            return null;
        }

        if ($response->json('exitCode') !== 0 || str_contains((string) $response->json('stdout'), '"deny"')) {
            $sort .= ' (refused)';
        }

        $this->waits[$sort][] = $response->transferStats->getTransferTime() * 1000;

        preg_match_all('/'.self::MESSAGE_WORD.'\d+-\d+/', (string) $response->json('stdout'), $found);

        foreach (array_unique($found[0]) as $word) {
            $this->messages[$word] = ($this->messages[$word] ?? 0) + 1;
        }

        return null;
    }
}
