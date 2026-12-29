<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\Http\Pages\ArtifactCommentsPage;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactCommentsPage::class)]
#[RequiresOptionalDomain(CommentsDomain::class)]
final class ArtifactCommentsPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_its_readers_open_the_comments_and_nobody_else(): void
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

        $this->withExceptionHandling()->get(route('artifacts.comments', $id))->assertNotFound();
    }
}
