<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use App\Engine\Records\RecordReference;
use Domain\Artifacts\Jobs\DockNewArtifact;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\Tests\Support\SeedsAgentLines;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockNewArtifact::class)]
final class DockNewArtifactTest extends EngineTestCase
{
    use PublishesArtifacts;
    use SeedsAgentLines;

    public function test_an_agent_far_down_docks_its_artifact_in_the_chat_of_the_user_with_the_first_version(): void
    {
        Storage::fake('artifacts');

        [$chatId, $agent] = $this->agentTwoDownFromAChat();

        $artifactId = $this->artifactOf($agent, 'Checkout screens')->id;

        $this->assertSame([], $this->dockedIn($chatId));

        $this->publish($agent, $artifactId, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders</h1>',
            ],
        ]);

        $this->assertSame([RecordReference::to(Artifact::class, $artifactId)->toText()], $this->dockedIn($chatId));
    }

    /**
     * The records on the open cards of the chat.
     *
     * @return list<string>
     */
    private function dockedIn(string $chatId): array
    {
        return DockItem::query()->openIn($chatId)->pluck('record')->all();
    }
}
