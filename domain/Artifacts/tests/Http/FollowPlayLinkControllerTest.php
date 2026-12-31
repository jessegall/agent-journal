<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Controllers\FollowPlayLinkController;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\OneUnreadableArtifact;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Artifacts\Tests\Support\UnreadableArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FollowPlayLinkController::class)]
final class FollowPlayLinkControllerTest extends EngineTestCase
{
    use PlaysArtifacts;
    use SeedsAccounts;

    private const string CHROME = '"Chromium";v="153", "Google Chrome";v="153"';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');

        config(['artifacts.play_port' => '54710']);

        $this->withExceptionHandling();
    }

    public function test_a_link_to_an_artifact_the_person_sees_answers_with_where_it_is_played(): void
    {
        [, $id] = $this->playableDesign();

        $this->follow($id, $id)->assertRedirect()
            ->assertInertiaFlash('follow.version', 1)
            ->assertInertiaFlash('follow.play.askHref', self::JOURNAL."/artifacts/{$id}/play")
            ->assertInertiaFlash('follow.play.screens.1.name', 'done');
    }

    public function test_a_link_to_an_artifact_there_is_none_of_answers_with_nothing(): void
    {
        [, $id] = $this->playableDesign();

        $this->follow($id, '01arz3ndektsv4rrffq69g5fav')->assertRedirect()->assertInertiaFlash('follow.play', null);
    }

    public function test_somebody_who_may_not_read_the_artifact_follows_no_link_of_it(): void
    {
        [, $id] = $this->playableDesign();

        $this->app->make(Gate::class)->policy(Artifact::class, UnreadableArtifacts::class);

        $this->follow($id, $id)->assertNotFound();
    }

    public function test_a_link_to_an_artifact_the_person_may_not_read_answers_as_one_there_is_none_of(): void
    {
        [, $id] = $this->playableDesign();
        [, $hidden] = $this->playableDesign(OneUnreadableArtifact::TITLE);

        $this->app->make(Gate::class)->policy(Artifact::class, OneUnreadableArtifact::class);

        $this->follow($id, $hidden)->assertRedirect()
            ->assertInertiaFlash('follow.play', null)
            ->assertInertiaFlash('follow.version', 0);
    }

    /**
     * @param  string  $artifactId
     * @param  string  $target
     * @return TestResponse
     */
    private function follow(string $artifactId, string $target): TestResponse
    {
        $named = ['target' => $target];

        return $this->withHeaders([
            'Sec-CH-UA' => self::CHROME,
            'Sec-Fetch-Site' => 'same-origin',
        ])
            ->post(self::JOURNAL."/artifacts/{$artifactId}/play/follow", $named);
    }
}
