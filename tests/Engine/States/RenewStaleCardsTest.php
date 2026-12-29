<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\States\Commands\RenewToolCard\RenewToolCardCommand;
use App\Engine\States\Jobs\RenewStaleCards;
use App\Engine\States\Models\ToolCard;
use App\Engine\States\ToolCardForm;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(RenewStaleCards::class)]
final class RenewStaleCardsTest extends EngineTestCase
{
    use SeedsAccounts;

    #[WritesRecords('A card as a version before wrote it: no form, and JSON of today cannot read it.')]
    public function test_the_job_of_every_minute_writes_a_card_of_another_form_anew(): void
    {
        $agent = $this->agentActor();
        $run = $this->workInRun($agent, 'chat');

        $this->dispatch(new RenewToolCardCommand($agent->actorId()));

        DB::table('tool_cards')->where('actor_id', $agent->actorId())->update(['card' => '{}', 'form' => null]);

        $this->app->call([new RenewStaleCards(), 'handle']);

        $card = ToolCard::query()->forActor($agent)->sole();

        $this->assertTrue($card->holdsFor($run->id));
        $this->assertTrue($card->form->select(ToolCardForm::current())->isDefined());
    }

    public function test_with_nothing_stale_it_sends_one_query(): void
    {
        DB::enableQueryLog();

        $this->app->call([new RenewStaleCards(), 'handle']);

        $this->assertCount(1, DB::getQueryLog());
        $this->assertNotEmpty((new \ReflectionClass(RenewStaleCards::class))->getAttributes(RunEvery::class));
    }
}
