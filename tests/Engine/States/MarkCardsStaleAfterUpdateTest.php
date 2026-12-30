<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Commands\RenewToolCard\RenewToolCardCommand;
use App\Engine\States\Listeners\MarkCardsStaleAfterUpdate;
use App\Engine\States\Models\ToolCard;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Database\Events\NoPendingMigrations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkCardsStaleAfterUpdate::class)]
final class MarkCardsStaleAfterUpdateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_update_leaves_no_card_of_before_in_use(): void
    {
        $agent = $this->agentActor();

        $this->workInRun($agent, 'chat');
        $this->dispatch(new RenewToolCardCommand($agent->actorId()));

        $this->assertSame(1, ToolCard::query()->notStale()->count());

        event(new NoPendingMigrations('down'));

        $this->assertSame(1, ToolCard::query()->notStale()->count());

        event(new NoPendingMigrations('up'));

        $this->assertSame(0, ToolCard::query()->notStale()->count());
    }
}
