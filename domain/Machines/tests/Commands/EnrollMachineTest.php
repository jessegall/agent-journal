<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Engine\Options\None;
use Domain\Machines\Commands\EnrollMachine\EnrollMachineCommand;
use Domain\Machines\Data\EnrollMachineData;
use Domain\Machines\Enums\EnrollOutcome;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Tests\Concerns\EnrollsMachines;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Throwable;

#[TestSubject(EnrollMachineCommand::class)]
final class EnrollMachineTest extends EngineTestCase
{
    use EnrollsMachines;

    public function test_the_request_stands_on_its_line_and_gives_the_machine_nothing(): void
    {
        $this->actor();
        $this->openSecureJournal();

        [, $offer] = $this->offerProcessLine();

        $this->assertSame(EnrollOutcome::Taken, $this->enroll($offer, 'tower'));
        $this->assertSame(hash('sha256', 'tower'), $offer->refresh()->key_digest->get());
        $this->assertSame('Tower', $offer->name->get());
        $this->assertTrue($offer->settled_at->isEmpty());
        $this->assertSame(0, Machine::query()->count());
    }

    public function test_the_same_key_may_say_it_again_and_another_key_is_refused(): void
    {
        $this->actor();
        $this->openSecureJournal();

        [, $offer] = $this->offerProcessLine();

        $this->enroll($offer, 'tower');

        $this->assertSame(EnrollOutcome::Taken, $this->enroll($offer->refresh(), 'tower'));
        $this->assertSame(EnrollOutcome::LineTaken, $this->enroll($offer, 'stranger', 'Other'));
        $this->assertSame('Tower', $offer->refresh()->name->get());
    }

    public function test_a_line_that_ran_out_or_does_not_exist_takes_no_request(): void
    {
        $this->actor();
        $this->openSecureJournal();

        [, $offer] = $this->offerProcessLine();

        $this->travel(5)->minutes();

        $this->assertSame(EnrollOutcome::NoLine, $this->enroll($offer, 'tower'));
        $this->assertSame(
            EnrollOutcome::NoLine,
            $this->dispatch(new EnrollMachineCommand(new None(), $this->enrollData('tower'))),
        );
        $this->assertTrue(MachineOffer::query()->findOrFail($offer->id)->key_digest->isEmpty());
    }

    public function test_random_values_are_refused_as_invalid_and_never_fail_otherwise(): void
    {
        $fields = ['key', 'name', 'places', 'memoryBytes', 'diskBytes', 'door', 'caller'];
        $junk = [
            '', ' ', 'x', str_repeat('a', 500), "a\0b", "line\nbreak", '-1', 0, -1, 65536, PHP_INT_MAX, 1.5,
            1.8e19, true, false, null, [], ['key' => 'value'],
        ];

        mt_srand(2574);

        for ($round = 0; $round < 200; $round++) {
            $field = $fields[mt_rand(0, count($fields) - 1)];
            $value = mt_rand(0, 4) === 0 ? Str::random(mt_rand(1, 70)) : $junk[mt_rand(0, count($junk) - 1)];

            try {
                $data = $this->enrollData('tower', [$field => $value]);

                $this->assertInstanceOf(EnrollMachineData::class, $data);
            } catch (Throwable $refused) {
                $this->assertInstanceOf(ValidationException::class, $refused, "{$field}: ".var_export($value, true));
            }
        }
    }
}
