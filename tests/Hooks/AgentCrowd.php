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
use Domain\Core\Inboxes\Data\CreateInboxData;
use GuzzleHttp\Handler\CurlMultiHandler;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Promise\Utils;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;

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
     * What was counted of the threads, by its name.
     *
     * @var array<string, list<int>>
     */
    private array $threads = [];

    private float $endsAt = 0.0;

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
     * Makes the agents, with a new user whose agents they are.
     */
    public function gather(int $count): void
    {
        $user = new User();
        $user->name = 'Ada';
        $user->email = Str::ulid()->toBase32().'@example.com';
        $user->password = Str::random(32);
        $user->save();

        $this->current->actAs($user);

        $accountId = strtolower((string) Str::ulid());
        $account = CreateLocalAccountData::new($this->providers->ofDriver(PrintDriver::class));

        $this->commands->dispatch(new CreateLocalAccountCommand($accountId, $account));

        for ($number = 1; $number <= $count; $number++) {
            $this->agents[] = $this->newAgent($user, $accountId, $number);
        }
    }

    /**
     * Has every agent work for so many seconds, after an opening that is not counted.
     */
    public function work(int $seconds, int $seed): void
    {
        mt_srand($seed);

        Utils::all(array_map($this->open(...), $this->agents))->wait();

        $this->waits = [];
        $this->refusals = [];
        $this->endsAt = microtime(true) + $seconds;

        Utils::all([$this->watchThreads(), ...array_map($this->goOn(...), $this->agents)])->wait();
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

        foreach ($this->threads as $name => $counts) {
            $lines[] = sprintf('%-40s %7s %7.1f %7s %7s %7d', $name, '', array_sum($counts) / count($counts), '', '', max($counts));
        }

        foreach ($this->refusals as $status => $count) {
            $lines[] = "answered {$status}: {$count}";
        }

        return implode("\n", $lines)."\n";
    }

    private function newAgent(User $user, string $accountId, int $number): PlayedAgent
    {
        $data = CreateAgentData::new(driver: PrintDriver::class, model: 'haiku', effort: 'low', name: "Played {$number}");
        $agent = $this->commands->dispatch(new CreateAgentCommand($accountId, $data));
        $members = [$user->actorId(), $agent->actorId];
        $inbox = $this->commands->dispatch(new CreateInboxCommand(CreateInboxData::new("Trial {$number}"), $members));
        $token = Str::random(40);

        $this->commands->dispatch(new CreateDriverRunCommand(
            $agent->actorId,
            $inbox->id,
            DriverRun::hashOf($token),
            PrintDriver::class,
            workingFolder: new Some('/projects/current'),
        ));

        return new PlayedAgent($token, $number);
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

        $pause = $agent->pause();

        return $this->send($agent, $agent->nextHook(), $pause)->then(fn (): PromiseInterface => $this->goOn($agent));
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
            function (mixed $answer): PromiseInterface {
                $text = $answer instanceof Response ? $answer->body() : '';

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
        $sort = trim($hook['hook_event_name'].' '.($hook['tool_name'] ?? ''));

        return $this->http->setHandler($this->transfer)->async()
            ->timeout(60)
            ->withToken($agent->token)
            ->withHeaders([HookController::KEY_HEADER => (string) Str::ulid()])
            ->withOptions(['delay' => $pause])
            ->post(self::ADDRESS, $hook)
            ->buildPromise()
            ->then(fn (mixed $answer): null => $this->note($sort, $answer));
    }

    private function note(string $sort, mixed $answer): null
    {
        if (! $answer instanceof Response || ! $answer->ok()) {
            $status = $answer instanceof Response ? $answer->status() : 0;
            $this->refusals[$status] = ($this->refusals[$status] ?? 0) + 1;

            return null;
        }

        if ($answer->json('exitCode') !== 0 || str_contains((string) $answer->json('stdout'), '"deny"')) {
            $sort .= ' (refused)';
        }

        $this->waits[$sort][] = $answer->transferStats->getTransferTime() * 1000;

        return null;
    }
}
