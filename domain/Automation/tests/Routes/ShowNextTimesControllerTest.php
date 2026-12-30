<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Routes;

use Domain\Automation\Http\Controllers\ShowNextTimesController;
use Domain\Automation\Tests\Support\MakesAutomations;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowNextTimesController::class)]
final class ShowNextTimesControllerTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_a_form_shows_the_next_three_times_before_it_is_saved(): void
    {
        $this->actor();

        $this->travelTo('2027-03-26T12:00:00Z');

        $response = $this->postJson('/automation-times', [
            'localTime' => '2027-02-01T02:30',
            'timezone' => 'Europe/Amsterdam',
            'repeat' => [
                'type' => 'every_day',
                'hours' => 1,
                'days' => [],
                'missedTimes' => 'only-last',
                'until' => null,
            ],
        ]);

        $response->assertSuccessful();

        $this->assertSame([
            [
                'at' => '2027-03-27T01:30:00Z',
                'isMoved' => false,
            ],
            [
                'at' => '2027-03-28T01:30:00Z',
                'isMoved' => true,
            ],
            [
                'at' => '2027-03-29T00:30:00Z',
                'isMoved' => false,
            ],
        ], $response->json('times'));

        $this->assertDatabaseCount('automations', 0);
    }

    public function test_a_trigger_that_does_not_exist_is_refused(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $this->postJson('/automation-times', [
            'type' => 'made-up',
            'localTime' => '2027-02-01T02:30',
            'timezone' => 'Europe/Amsterdam',
        ])->assertUnprocessable()->assertJsonValidationErrors('type');
    }

    public function test_a_form_that_is_not_complete_is_refused_at_its_field(): void
    {
        $this->actor();

        try {
            $this->postJson('/automation-times', [
                'localTime' => '2027-02-01T09:00',
                'timezone' => 'Europe/Amsterdam',
                'repeat' => [
                    'type' => 'chosen_days',
                    'days' => [],
                ],
            ]);

            $this->fail('The form was taken.');
        } catch (ValidationException $refused) {
            $this->assertSame(['repeat.days'], array_keys($refused->errors()));
        }
    }

    public function test_only_who_is_signed_in_reads_the_times(): void
    {
        $this->assertThrows(fn () => $this->postJson('/automation-times'), AuthenticationException::class);
    }
}
