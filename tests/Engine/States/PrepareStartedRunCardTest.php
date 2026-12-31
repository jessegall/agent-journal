<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Listeners\PrepareStartedRunCard;
use App\Engine\States\Models\ToolCard;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PrepareStartedRunCard::class)]
final class PrepareStartedRunCardTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_each_run_has_its_card_as_soon_as_it_starts(): void
    {
        $agent = $this->agentActor();
        $first = $this->workInRun($agent, 'chat');

        $this->assertTrue(ToolCard::query()->forActor($agent)->sole()->holdsFor($first->id));

        $second = $this->workInRun($agent, 'chat');

        $this->assertTrue(ToolCard::query()->forActor($agent)->sole()->holdsFor($second->id));
    }
}
