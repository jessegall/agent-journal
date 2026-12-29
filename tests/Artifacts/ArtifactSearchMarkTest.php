<?php

declare(strict_types=1);

namespace Tests\Artifacts;

use App\Engine\Drivers\Enums\ToolType;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Chat\Entries\ShownSearchReader;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedToolAnswer;

#[TestSubject(ShownSearchReader::class)]
final class ArtifactSearchMarkTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;
    use SeedsInbox;
    use SeedsToolCalls;

    private const string TITLE = 'Plan for the new shop';

    public function test_the_line_of_a_search_in_a_record_names_it_only_for_who_may_see_it(): void
    {
        $first = $this->actor();
        $agent = $this->agentActor();
        $second = $this->agentActor();
        $chat = $this->openInbox('Shop', [$first, $second, $agent]);
        $id = $this->artifactOf($agent, self::TITLE)->id;
        $runId = $this->startChatRun($agent, $chat->id);
        $input = ['words' => 'shop', 'record' => "artifact:{$id}"];

        $hits = RecordedToolAnswer::ofClaude(json_encode([['title' => 'Talk']], JSON_THROW_ON_ERROR));

        $this->finishTool($runId, 'call-1', $input, $hits, 'mcp__journal__search', ToolType::Journal);

        $reader = $this->app->make(ShownSearchReader::class);
        $marks = ChatMark::query()->inInbox($chat->id)->get();
        $mark = $marks->sole()->id;

        $this->assertStringContainsString(self::TITLE, $reader->searchesOf($marks, $first->actorId())[$mark]->place);
        $this->assertSame(
            __('chat.search_mark.record_unknown'),
            $reader->searchesOf($marks, $second->actorId())[$mark]->place,
        );
    }
}
