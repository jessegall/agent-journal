<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CreateIntegrationChange\CreateIntegrationChangeCommand;
use Domain\Integrations\Data\CreateIntegrationChangeData;
use Domain\Integrations\Data\PreparedRequestData;
use Domain\Integrations\Enums\ActionMethod;
use Domain\Integrations\Enums\BodyFormat;
use Domain\Integrations\Events\IntegrationChangeCreated;
use Domain\Integrations\Exceptions\IntegrationChangeRefused;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateIntegrationChangeCommand::class)]
final class CreateIntegrationChangeTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_one_change_of_an_agent_waits_at_a_time_and_a_new_one_is_made_once_it_ran_out(): void
    {
        $this->startChat();

        $this->recordEvents();

        $first = $this->create('Gent');

        $this->assertRaisedTimes(IntegrationChangeCreated::class, 1);
        $this->assertSame($first, $this->create('Gent'));

        $this->assertThrows(fn () => $this->create('Leuven'), IntegrationChangeRefused::class);

        $this->travel(61)->minutes();

        $this->assertNotSame($first, $this->create('Leuven'));
    }

    /**
     * The id of the change the agent prepares for the city.
     */
    private function create(string $city): string
    {
        $request = PreparedRequestData::from([
            'method' => ActionMethod::Post,
            'target' => '/alerts',
            'format' => BodyFormat::Json,
            'body' => ['city' => $city],
        ]);

        $name = $this->nameOf($this->account, 'createAlert');
        $data = CreateIntegrationChangeData::new('Create an alert', $name, $request, $this->chatId);
        $command = new CreateIntegrationChangeCommand($this->account->id, $data);

        return $this->asActor($this->agent, fn (): string => $this->dispatch($command)->id);
    }
}
