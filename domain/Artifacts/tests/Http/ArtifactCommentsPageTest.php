<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\Http\Pages\ArtifactCommentsPage;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Artifacts\Tests\Support\SeedsVisitorComments;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactCommentsPage::class)]
#[RequiresOptionalDomain(CommentsDomain::class)]
final class ArtifactCommentsPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;
    use SeedsVisitorComments;

    public function test_it_shows_what_visitors_wrote(): void
    {
        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $owner = $this->actor();

        [, $id] = $this->publishedScreen();

        $this->signIn($owner);
        $comment = $this->visitorComment($id);

        $this->get(route('artifacts.comments', $id))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('visitorComments.0.id', $comment->id)
                ->has('visitorComments.0.send.href')
                ->has('visitorComments.0.remove.href'));

        $this->actor();

        $this->get(route('artifacts.comments', $id))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->missing('visitorComments.0.send.href')
                ->where('visitorComments.0.isSent', false)
                ->has('visitorComments.0.remove.href'));
    }

    public function test_every_user_opens_the_comments(): void
    {
        $this->actor();

        $id = $this->artifactOf($this->agentActor())->id;

        $this->get(route('artifacts.comments', $id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('artifacts/Comments')
                ->where('head.commentsHref', route('artifacts.comments', $id))
                ->has('comments.comments.sendHref'));

        $this->actor();

        $this->get(route('artifacts.comments', $id))->assertOk();
    }
}
