<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Events\RecordShareEvent;
use App\Engine\Records\Events\RecordTransferEvent;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Artifacts\Http\Pages\ArtifactsIndexPage;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactsIndexPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ArtifactsIndexPageWithChatTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;
    use SeedsInbox;

    private Actor $owner;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->actor();
    }

    public function test_the_list_hears_only_the_shares_that_change_which_artifacts_it_holds(): void
    {
        $agent = $this->agentActor();
        $chat = $this->openInbox('Designs', [$this->owner, $agent]);

        $this->artifactOf($agent);

        $all = $this->listedEvents();
        $chosen = $this->listedEvents(['chat' => $chat->id]);
        $ofViewer = self::shareAt($this->owner);
        $ofAgent = self::shareAt($agent);

        $this->assertContains($ofViewer, $all);
        $this->assertNotContains(DataResolver::broadcastNameOf(RecordTransferEvent::class), $all);
        $this->assertNotContains(DataResolver::broadcastNameOf(RecordShareEvent::class), $all);
        $this->assertNotContains($ofAgent, $all);
        $this->assertContains($ofAgent, $chosen);
    }

    /**
     * The name a share with the actor reaches a page under.
     */
    private static function shareAt(Actor $actor): string
    {
        $place = RecordReference::toActor($actor->actorId());

        return DataResolver::broadcastNameAt(RecordShareEvent::class, $place);
    }

    /**
     * The events the items of the list are read again for.
     *
     * @param  array<string, string>  $query
     * @return list<string>
     */
    private function listedEvents(array $query = []): array
    {
        $page = $this->get(route('artifacts.index', $query))->viewData('page');

        return array_merge(...array_column($page['liveProps']['results']['listeners'], 'events'));
    }
}
