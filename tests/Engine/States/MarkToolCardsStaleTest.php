<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Commands\MarkToolCardsStale\MarkToolCardsStaleCommand;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Models\ToolCard;
use Illuminate\Support\Str;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[CommandTest(MarkToolCardsStaleCommand::class)]
#[WritesRecords('a card without the agent and the run it would come from')]
final class MarkToolCardsStaleTest extends EngineTestCase
{
    public function test_no_card_answers_until_it_is_written_again(): void
    {
        $actor = $this->actor();
        $runId = (string) Str::ulid();

        ToolCard::create($actor, new ToolCardData($runId, []));

        $this->dispatch(new MarkToolCardsStaleCommand());

        $this->assertFalse(ToolCard::query()->forActor($actor)->sole()->holdsFor($runId));

        $card = ToolCard::query()->forActor($actor)->sole();

        $card->rewrite(new ToolCardData($runId, []));

        $this->assertTrue($card->holdsFor($runId));
        $this->assertFalse($card->holdsFor((string) Str::ulid()));
    }
}
