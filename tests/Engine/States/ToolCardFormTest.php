<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Models\ToolCard;
use App\Engine\States\ToolCardForm;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolCardForm::class)]
final class ToolCardFormTest extends EngineTestCase
{
    use SeedsAccounts;

    #[WritesRecords('A card as a version before wrote it: another form, and a rule without a field of today.')]
    public function test_a_card_of_another_form_holds_for_no_run_and_is_never_read(): void
    {
        $agent = $this->agentActor();
        $run = $this->workInRun($agent, 'chat');

        ToolCard::markStale();
        $old = ['runId' => $run->id, 'frames' => [['rules' => [['reach' => ['folder' => '/project']]]]]];

        DB::table('tool_cards')->where('actor_id', $agent->actorId())->delete();
        DB::table('tool_cards')->insert([
            'id' => strtolower((string) str()->ulid()),
            'actor_id' => $agent->actorId(),
            'card' => json_encode($old),
            'is_stale' => false,
            'form' => str_repeat('0', 40),
        ]);

        $card = ToolCard::query()->forActor($agent)->sole();

        $this->assertFalse($card->holdsFor($run->id));
        $this->assertFalse($card->isWrittenFrom('any'));
        $this->assertSame(1, ToolCard::query()->stale()->count());
        $this->assertSame(0, ToolCard::query()->notStale()->count());
    }
}
