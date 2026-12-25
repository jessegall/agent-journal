<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Integrations\Dto\TransferPlace;
use Domain\Integrations\Support\TransferPlaceKeeper;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TransferPlaceKeeper::class)]
final class TransferPlaceKeeperTest extends EngineTestCase
{
    public function test_an_agent_has_four_places_and_leaves_the_others_theirs(): void
    {
        $this->assertCount(4, $this->placesOf('one', 5));
        $this->assertCount(1, $this->placesOf('two', 1));
    }

    public function test_all_agents_together_leave_half_of_the_requests_of_the_journal_free(): void
    {
        foreach (['one', 'two', 'three', 'four'] as $agent) {
            $this->assertCount(4, $this->placesOf($agent, 4));
        }

        $this->assertCount(0, $this->placesOf('five', 1));
    }

    public function test_a_place_is_given_back_when_everything_was_sent_and_when_the_transfer_breaks_off(): void
    {
        [$place] = $this->placesOf('one', 4);

        $response = $place->during(static fn (): Response => new StreamedResponse(static function (): void {
            throw new RuntimeException('The server broke it off.');
        }));

        $this->assertCount(0, $this->placesOf('one', 1));

        try {
            $response->sendContent();
        } catch (RuntimeException) {
        }

        $places = $this->placesOf('one', 1);

        $this->assertCount(1, $places);

        $places[0]->during(static fn (): Response => new Response());

        $this->assertCount(1, $this->placesOf('one', 1));
    }

    public function test_the_place_of_a_transfer_nobody_keeps_is_free_after_a_while_and_one_that_goes_on_stays(): void
    {
        [$kept] = $this->placesOf('one', 4);

        $this->travel(TransferPlace::SECONDS - 10)->seconds();

        $kept->keep();

        $this->travel(20)->seconds();

        $this->assertCount(3, $this->placesOf('one', 4));
    }

    /**
     * The places the agent gets when it takes the number of them.
     *
     * @return list<TransferPlace>
     */
    private function placesOf(string $agentId, int $count): array
    {
        $keeper = $this->app->make(TransferPlaceKeeper::class);
        $places = [];

        for ($number = 1; $number <= $count; $number++) {
            array_push($places, ...$keeper->placeFor($agentId));
        }

        return $places;
    }
}
