<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use App\Engine\Records\Contracts\RecordTypeRegistry;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestResponse;
use Tests\Everything\Inputs\CallInput;
use Tests\Everything\Inputs\RecordFinder;
use Tests\Everything\Inputs\RefusalRules;

/**
 * Makes one call with each of its inputs, takes back what each changed, and gathers what went wrong.
 */
trait CallsWithEachInput
{
    /**
     * How much of a refusal is shown.
     */
    private const int MOST_WORDS = 160;

    /**
     * Fails when a call goes wrong, or when none of its valid inputs is let through.
     *
     * @param  string  $kind  what the call is, such as command, for the count of the calls
     * @param  string  $name
     * @param  Closure  $make  gives the inputs with the records of a finder and the rules kept so far, and the call
     * @param  Closure(TestResponse): string  $refusal  why the call was refused, in words; blank for one that was not
     */
    private function assertEachRunsOrIsRefused(string $kind, string $name, Closure $make, Closure $refusal): void
    {
        [$inputs, $call] = $this->callThatRuns($make, $refusal);
        $guard = new CallGuard($this->app->make('events'));
        $faults = [];
        $refusals = [];
        $hasRun = false;
        $hasFailed = false;

        foreach ($inputs as $input) {
            DB::statement('SAVEPOINT one_call');

            $response = $guard->during(static fn (): TestResponse => $call($input));
            $reason = $refusal($response);
            $found = $guard->takeFaults();

            if ($response->status() >= 500 && $found === []) {
                $found[] = "answers {$response->status()} ".self::failureIn($response);
            }

            if ($input->mustBeRefused && $reason === '') {
                $found[] = FaultSummary::TAKEN;
            }

            array_push($faults, ...array_map(static fn (string $fault): string => "[{$input->name}] {$fault}", $found));

            FaultSummary::note("{$name} [{$input->name}]", $found);

            FaultSummary::count($kind.($input->isValid ? ', valid' : ', wrong'));

            $hasRun = $hasRun || ($input->isValid && $reason === '');

            $hasFailed = $hasFailed || ($input->isValid && $response->status() >= 500);

            if ($input->isValid && $reason !== '') {
                $refusals[] = "{$input->name}: {$reason}";
            }

            DB::statement('ROLLBACK TO SAVEPOINT one_call');

            Cache::flush();
            $this->flushSession();

            if ($input->isValid) {
                array_push($faults, ...$this->faultsAsOthers($kind, $name, $call, $input, $guard));
            }
        }

        $isUncallable = UncallableRegistry::includes($name);

        if (! $hasRun && ! $hasFailed && ! $isUncallable) {
            array_push($faults, ...$this->faultsOfNeverRun($name, Str::limit($refusals[0] ?? '', self::MOST_WORDS)));
        }

        if ($hasRun && $isUncallable) {
            $fault = 'this can be called: take it out of UncallableRegistry';

            $faults[] = $fault;

            FaultSummary::note($name, [$fault]);
        }

        $this->assertSame([], $faults);
    }

    /**
     * The actors who make the same calls beside the first caller, and must get no more than a refusal; none here.
     *
     * @param  string  $kind
     * @return list<string>
     */
    private function otherViewers(string $kind): array
    {
        return [];
    }

    /**
     * What goes wrong when others make the call with the input.
     *
     * @param  string  $kind
     * @param  string  $name
     * @param  Closure(CallInput): TestResponse  $call
     * @param  CallInput  $input
     * @param  CallGuard  $guard
     * @return list<string>
     */
    private function faultsAsOthers(string $kind, string $name, Closure $call, CallInput $input, CallGuard $guard): array
    {
        $faults = [];

        foreach ($this->otherViewers($kind) as $actorId) {
            DB::statement('SAVEPOINT one_call');

            $this->viewAs($actorId);

            $response = $guard->during(static fn (): TestResponse => $call($input));
            $found = $guard->takeFaults();

            if ($response->status() >= 500 && $found === []) {
                $found[] = "answers {$response->status()} ".self::failureIn($response);
            }

            $label = "[{$input->name}, as a second user]";

            array_push($faults, ...array_map(static fn (string $fault): string => "{$label} {$fault}", $found));

            FaultSummary::note("{$name} {$label}", $found);

            DB::statement('ROLLBACK TO SAVEPOINT one_call');

            Cache::flush();
            $this->flushSession();

            $this->viewAs($this->recordIds[self::VIEWER]);
        }

        return $faults;
    }

    /**
     * Signs in the actor for the calls that follow.
     */
    private function viewAs(string $actorId): void {}

    /**
     * The faults of a call that no valid input runs.
     *
     * @param  string  $name
     * @param  string  $refusal
     * @return list<string>
     */
    private function faultsOfNeverRun(string $name, string $refusal): array
    {
        $fault = FaultSummary::NEVER_RAN.$refusal;

        FaultSummary::note($name, [$fault]);

        return [$fault];
    }

    /**
     * The inputs and the call with the first records it takes: a task that is done cannot be blocked, and another can.
     * The rules by which it refuses are kept, and the inputs made again to follow those too.
     *
     * @param  Closure  $make  gives the inputs with the records of a finder and the rules kept so far, and the call
     * @param  Closure(TestResponse): string  $refusal
     * @return array{list<CallInput>, Closure(CallInput): TestResponse}
     */
    private function callThatRuns(Closure $make, Closure $refusal): array
    {
        $types = $this->app->make(RecordTypeRegistry::class);
        $refusals = RefusalRules::listenTo($this->app->make('validator'));
        $rules = [];
        $first = [];

        for ($turn = 0; $turn < RecordFinder::TURNS; $turn++) {
            $finder = new RecordFinder(DB::connection(), $types, $this->recordIds, $turn);

            do {
                $made = $make($finder, $rules);
                $known = count($rules);

                foreach (self::likeliestOf($made[0]) as $input) {
                    $refusals->forget();

                    if ($this->isTaken($made[1], $input, $refusal)) {
                        return $made;
                    }

                    $rules = [...$refusals->refusing(), ...$rules];
                }
            } while (count($rules) > $known);

            $first = $first === [] ? $made : $first;
        }

        return $first;
    }

    /**
     * The first two valid inputs: the smallest, and the one with everything filled in.
     *
     * @param  list<CallInput>  $inputs
     * @return list<CallInput>
     */
    private static function likeliestOf(array $inputs): array
    {
        return array_slice(array_filter($inputs, static fn (CallInput $input): bool => $input->isValid), 0, 2);
    }

    /**
     * Whether the call goes through with the input, or breaks on it, which is a fault to show.
     *
     * @param  Closure(CallInput): TestResponse  $call
     * @param  CallInput  $input
     * @param  Closure(TestResponse): string  $refusal
     * @return bool
     */
    private function isTaken(Closure $call, CallInput $input, Closure $refusal): bool
    {
        DB::statement('SAVEPOINT one_try');

        $response = $call($input);
        $isTaken = $refusal($response) === '' || $response->status() >= 500;

        DB::statement('ROLLBACK TO SAVEPOINT one_try');

        Cache::flush();
        $this->flushSession();

        return $isTaken;
    }

    /**
     * Why a page or an address refused, in the words of its answer; blank for one that did not.
     */
    private static function refusalIn(TestResponse $response): string
    {
        $errors = $response->baseResponse->isRedirection() ? session('errors') : null;

        if ($errors !== null && $errors !== []) {
            // The session of the journal keeps them as plain lists, and gives a bag back within the same request.
            return implode(' ', Arr::flatten($errors instanceof ViewErrorBag ? $errors->all() : (array) $errors));
        }

        if ($response->isRedirect(route('login')) && request()->routeIs('setup.*')) {
            return 'sent to the page to sign in';
        }

        if ($response->status() < 400) {
            return '';
        }

        return "{$response->status()} ".self::failureIn($response);
    }

    /**
     * @param  TestResponse  $response
     * @return string
     */
    private static function failureIn(TestResponse $response): string
    {
        if ($response->exception === null) {
            return '';
        }

        return CallGuard::lineOf($response->exception);
    }
}
