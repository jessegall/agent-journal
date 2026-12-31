<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use App\Drivers\DockerProcessLauncher;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\MessageRecorder;
use App\Engine\Bus\MessageCollector;
use App\Engine\Bus\MessagesSent;
use App\Engine\Recordings\Contracts\RecordedLines;
use App\Engine\Recordings\Dto\Recording;
use App\Engine\Recordings\RecordingInstaller;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Carbon;
use Illuminate\Support\Traits\ReflectsClosures;
use InvalidArgumentException;
use PHPUnit\Framework\Assert;
use Tests\Support\ForgetsSharedServices;
use Throwable;

/**
 * The journal of a test: it takes a river of events through the real ways, and is asserted on as a whole or after each.
 */
final class TestedJournal extends AssertableJournal
{
    use ForgetsSharedServices;
    use ReflectsClosures;

    /**
     * @var list<Closure>
     */
    private array $rules = [];

    private EventRecorder $events;

    private KeptTurns $turns;

    /**
     * Whether what leads to what is recorded already.
     */
    private bool $recordsChains = false;

    /**
     * @param  Application  $app
     * @param  Closure(bool): EventRecorder  $record  records the events from now on, with listeners running or not
     */
    public function __construct(private readonly Application $app, private readonly Closure $record)
    {
        parent::__construct(new Seen($this->recordedEvents(...), $this->keptTurns(...)));
    }

    /**
     * Keeps the events from now on without running their listeners.
     */
    public function record(): void
    {
        $this->events = ($this->record)(false);
    }

    /**
     * Holds the rule after every step of the rivers that follow. It gets what that step alone raised.
     */
    public function always(Closure $rule): self
    {
        $this->rules[] = $rule;

        return $this;
    }

    /**
     * Takes each happening in order, with all it sets off, and then hands the closure what they raised.
     *
     * A happening is a Command, an event or job of the bus, a closure that gets the results of the steps before by their
     * names and may give a happening back, or an ActingAs, Refused or Passes. A string key names the step.
     *
     * @param  array<array-key, mixed>  $happenings
     * @param  Closure  $assert  its parameters are typed as AssertableJournal or a class that extends it
     * @return self
     */
    public function dispatched(array $happenings, Closure $assert): self
    {
        $this->events = ($this->record)(true);
        $this->turns = KeptTurns::install($this->app);

        $this->quietProcesses();

        $results = [];
        $number = 0;

        foreach ($happenings as $name => $happening) {
            $number++;

            $step = $this->stepName($number, $name, $happening);
            $before = [count($this->events->raised()), count($this->turns->jobs())];

            $results[$name] = $this->take($step, $happening, $results);

            $this->holdRules($step, $this->seenSince($before));
        }

        $this->hand($assert, $this->seen);

        return $this;
    }

    /**
     * Takes the steps of a recorded run in order, hands the closure what they raised, and then asserts that each step led
     * to the same chains of commands and events as it did in the recording.
     *
     * @param  RecordedRun  $run
     * @param  Closure  $assert  its parameters are typed as AssertableJournal or a class that extends it
     * @param  list<string>  $compared  the beginnings of the class names to compare; all without one
     * @return self
     */
    public function replayed(
        RecordedRun $run,
        Closure $assert = static function (AssertableJournal $journal): void {},
        array $compared = [],
    ): self {
        $replay = new RecordedReplay($run, $this->recordChains());

        $this->dispatched($replay->steps(), $assert);

        $replay->assertSameChains(...$compared);

        return $this;
    }

    /**
     * Records what leads to what from now on, as the command that records a running journal does, in memory.
     */
    public function recordChains(): MemoryRecordedLines
    {
        $lines = new MemoryRecordedLines();

        $this->app->instance(RecordedLines::class, $lines);

        if (! $this->recordsChains) {
            $endless = CarbonImmutable::now()->addYears(100);

            $this->app->make(RecordingInstaller::class)->install(new Recording('test', $endless));

            $this->recordsChains = true;
        }

        // These took what recorded nothing when they were made.
        foreach ([MessageRecorder::class, MessageCollector::class, CommandBus::class, Bus\CommandBus::class] as $made) {
            $this->app->forgetInstance($made);
        }

        return $lines;
    }

    /**
     * Has a made-up turn reach no container; a launcher the test put in place itself stays.
     */
    private function quietProcesses(): void
    {
        if ($this->app->make(ProcessLauncher::class) instanceof DockerProcessLauncher) {
            $this->app->instance(ProcessLauncher::class, new QuietProcessLauncher());
        }
    }

    /**
     * The events recorded, failing when recording has not started.
     *
     * @return list<object>
     */
    private function recordedEvents(): array
    {
        if (! isset($this->events)) {
            Assert::fail('Call recordEvents() or journal->dispatched() before asserting what was raised.');
        }

        return $this->events->raised();
    }

    /**
     * The turns kept so far.
     *
     * @return list<object>
     */
    private function keptTurns(): array
    {
        if (isset($this->turns)) {
            return $this->turns->jobs();
        }

        return [];
    }

    /**
     * Takes one step, and says which one failed.
     *
     * @param  string  $step
     * @param  mixed  $happening
     * @param  array<array-key, mixed>  $results
     * @return mixed
     */
    private function take(string $step, mixed $happening, array $results): mixed
    {
        try {
            return $this->play($happening, $results);
        } catch (Throwable $failure) {
            throw new StepFailed("{$step} failed: {$failure->getMessage()}", 0, $failure);
        }
    }

    /**
     * Holds every rule against what the step alone raised.
     */
    private function holdRules(string $step, Seen $seen): void
    {
        foreach ($this->rules as $rule) {
            try {
                $this->hand($rule, $seen);
            } catch (Throwable $failure) {
                $where = $this->placeOf($rule);

                throw new StepFailed("After {$step}, the rule at {$where} broke: {$failure->getMessage()}", 0, $failure);
            }
        }
    }

    /**
     * Does what the happening says.
     *
     * @param  mixed  $happening
     * @param  array<array-key, mixed>  $results
     * @return mixed
     */
    private function play(mixed $happening, array $results): mixed
    {
        if ($happening instanceof Closure) {
            $given = $happening($results);
            $isHappening = $given instanceof BusMessage || $given instanceof Happening;

            if ($isHappening) {
                return $this->play($given, $results);
            }

            return $given;
        }

        return match (true) {
            $happening instanceof ActingAs => $this->actAs($happening, $results),
            $happening instanceof Refused => $this->refuse($happening, $results),
            $happening instanceof Passes => $this->pass($happening),
            $happening instanceof Command => $this->command($happening),
            $happening instanceof BusMessage => $this->send($happening),
            default => throw new InvalidArgumentException(get_debug_type($happening).' is no happening.'),
        };
    }

    /**
     * Takes the step as the actor.
     *
     * @param  ActingAs  $step
     * @param  array<array-key, mixed>  $results
     * @return mixed
     */
    private function actAs(ActingAs $step, array $results): mixed
    {
        $actorId = $step->actor instanceof Actor ? $step->actor->actorId() : $step->actor;
        $work = fn (): mixed => $this->play($step->happening, $results);

        return $this->app->make(CurrentActor::class)->actingAs($actorId, $work);
    }

    /**
     * Takes a step that has to be refused, with nothing raised.
     *
     * @param  Refused  $step
     * @param  array<array-key, mixed>  $results
     * @return null
     */
    private function refuse(Refused $step, array $results): null
    {
        $before = count($this->events->raised());

        try {
            $this->play($step->happening, $results);
        } catch (Throwable $refusal) {
            Assert::assertInstanceOf($step->exception, $refusal, $refusal->getMessage());
            Assert::assertCount($before, $this->events->raised(), 'The refused step still raised events.');

            return null;
        }

        Assert::fail("It was not refused with {$step->exception}.");
    }

    /**
     * Lets the time pass.
     */
    private function pass(Passes $step): null
    {
        Carbon::setTestNow(Carbon::now()->addSeconds($step->seconds));

        return null;
    }

    /**
     * Runs the command as a request would.
     *
     * @param  Command<mixed>  $command
     * @return mixed
     */
    private function command(Command $command): mixed
    {
        $this->forgetSharedServices();

        return $this->app->make(CommandBus::class)->dispatch($command);
    }

    /**
     * Sends an event or job as the bus sends those of a command, with the jobs the domains start for it.
     */
    private function send(BusMessage $event): null
    {
        $this->forgetSharedServices();

        $collector = $this->app->make(MessageCollector::class);

        $collector->open();

        $collector->collect($event);

        $bus = $this->app->make(Bus\CommandBus::class);

        foreach ($collector->pullAll() as $sent) {
            $bus->sendLeft($sent);
        }

        $this->app->make(Dispatcher::class)->dispatch(new MessagesSent());

        return null;
    }

    /**
     * What has been raised and started since the counts.
     *
     * @param  array{int, int}  $counts  how many events and turns there were
     * @return Seen
     */
    private function seenSince(array $counts): Seen
    {
        [$events, $turns] = $counts;
        $raised = array_slice($this->events->raised(), $events);
        $started = array_slice($this->turns->jobs(), $turns);

        return new Seen(static fn (): array => $raised, static fn (): array => $started);
    }

    /**
     * Calls the closure with a journal of each class its parameters name.
     */
    private function hand(Closure $closure, Seen $seen): void
    {
        $journals = [];

        foreach ($this->closureParameterTypes($closure) as $name => $type) {
            if (! is_string($type) || ! is_a($type, AssertableJournal::class, true)) {
                throw new InvalidArgumentException("\${$name} has to be typed as AssertableJournal or a class of it.");
            }

            $journals[] = $this->app->make($type, ['seen' => $seen]);
        }

        $closure(...$journals);
    }

    /**
     * How a failure names the step, such as Step 3 “the plan is approved” (ApprovePlanCommand).
     */
    private function stepName(int $number, int|string $name, mixed $happening): string
    {
        $inner = $happening;

        while ($inner instanceof ActingAs || $inner instanceof Refused) {
            $inner = $inner->happening;
        }

        $label = is_string($name) ? " “{$name}”" : '';
        $class = class_basename($inner);

        return "step {$number}{$label} ({$class})";
    }

    /**
     * The file and line of the closure.
     */
    private function placeOf(Closure $closure): string
    {
        $reflection = new \ReflectionFunction($closure);

        return basename((string) $reflection->getFileName()).":{$reflection->getStartLine()}";
    }
}
