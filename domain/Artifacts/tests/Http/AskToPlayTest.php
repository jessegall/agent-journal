<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Engine\Options\Some;
use Domain\Artifacts\Commands\ClaimPlayingFile\ClaimPlayingFileCommand;
use Domain\Artifacts\Commands\RecordPlayingFile\RecordPlayingFileCommand;
use Domain\Artifacts\Dto\ScreenOutcome;
use Domain\Artifacts\Http\Controllers\AskToPlayController;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactPlaying;
use Domain\Artifacts\Models\ArtifactPlayTicket;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Artifacts\Tests\Support\UnreadableArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AskToPlayController::class)]
final class AskToPlayTest extends EngineTestCase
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

    public function test_a_press_in_a_new_enough_chromium_gets_a_line_and_then_a_ticket_for_the_door(): void
    {
        [, $id] = $this->playableDesign();

        $this->press($id, self::CHROME)->assertRedirect()->assertInertiaFlash('play.ticket', null);

        $this->press($id, self::CHROME)->assertRedirect()->assertInertiaFlash('play.ticket');

        $kept = ArtifactPlayTicket::query()->sole();

        $this->assertSame([self::JOURNAL, self::DOOR], [$kept->journal_origin, $kept->door_origin]);
    }

    public function test_another_browser_gets_no_ticket(): void
    {
        [, $id] = $this->playableDesign();

        $this->press($id, '"Chromium";v="152"')->assertNotFound();
        $this->press($id, '')->assertNotFound();

        $this->assertSame(0, ArtifactPlayTicket::query()->count());
    }

    public function test_the_sheet_says_when_the_file_was_finished_and_forgets_it_once_it_is_made_again(): void
    {
        [, $id] = $this->playableDesign();
        Queue::fake();
        $this->press($id, self::CHROME);
        $this->assertSheetFinishedAt($id, null);

        $playing = ArtifactPlaying::query()->sole();
        $claim = (string) Str::ulid();
        $this->dispatch(new ClaimPlayingFileCommand($playing->version_id, $claim));
        $outcome = new ScreenOutcome($playing->id, 3, reason: new Some('file_too_large'));
        $this->dispatch(new RecordPlayingFileCommand($playing->version_id, $claim, $outcome, 'earlier rules'));
        $this->assertSheetFinishedAt($id, $playing->refresh()->updated_at?->toIso8601String());

        $this->press($id, self::CHROME);
        $this->assertSheetFinishedAt($id, null);
    }

    public function test_somebody_who_may_not_read_the_artifact_gets_no_ticket(): void
    {
        [, $id] = $this->playableDesign();

        $this->app->make(Gate::class)->policy(Artifact::class, UnreadableArtifacts::class);

        $this->press($id, self::CHROME)->assertNotFound();

        $this->assertSame(0, ArtifactPlayTicket::query()->count());
    }

    public function test_the_page_offers_play_with_the_door_in_its_policy_or_nothing(): void
    {
        [, $id] = $this->playableDesign();
        $address = self::JOURNAL."/artifacts/{$id}";

        $page = $this->withHeaders(['Sec-CH-UA' => self::CHROME])->get($address)->assertOk()
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertInertia(static fn (AssertableInertia $shown): AssertableInertia => $shown
                ->where('play.doorAddress', self::DOOR.'/play')
                ->where('play.screens.1.name', 'done')
                ->where('play.screens.1.href', self::JOURNAL."/artifacts/{$id}/versions/1?screen=2"));

        $this->assertStringContainsString(
            "form-action 'self' ".self::DOOR.'/play;',
            (string) $page->headers->get('Content-Security-Policy'),
        );

        $this->assertStringContainsString(
            'frame-src '.self::JOURNAL.'/artifact-screens/ '.self::DOOR.'/play;',
            (string) $page->headers->get('Content-Security-Policy'),
        );

        $this->withHeaders(['Sec-CH-UA' => ''])->get($address)->assertInertia(
            static fn (AssertableInertia $shown): AssertableInertia => $shown->where('play', null)
                ->where('playBlocked', __('artifacts.play.browser')),
        );

        config(['artifacts.play_port' => null]);

        $this->withHeaders(['Sec-CH-UA' => self::CHROME])->get($address)
            ->assertHeader('Referrer-Policy', 'same-origin')
            ->assertInertia(static fn (AssertableInertia $shown): AssertableInertia => $shown->where('play', null)
                ->where('playBlocked', __('artifacts.play.address')));

        config(['artifacts.play_port' => '']);

        $this->withHeaders(['Sec-CH-UA' => self::CHROME])->get($address)->assertInertia(
            static fn (AssertableInertia $shown): AssertableInertia => $shown->where('play', null)
                ->where('playBlocked', null),
        );
    }

    public function test_the_page_offers_no_play_for_a_design_with_nothing_to_play(): void
    {
        [$user, $id] = $this->playableDesign();

        $this->publish($user, $id, 1, [
            [
                'path' => 'screens/home.html',
                'text' => '<style>a:hover{color:red}</style><h1>Home</h1>',
            ],
        ]);

        $page = $this->withHeaders(['Sec-CH-UA' => self::CHROME])->get(self::JOURNAL."/artifacts/{$id}");

        $page->assertInertia(static fn (AssertableInertia $shown): AssertableInertia => $shown->where('play', null)
            ->where('playBlocked', null));
    }

    /**
     * @param  string  $artifactId
     * @param  string  $brands
     * @return TestResponse
     */
    private function press(string $artifactId, string $brands): TestResponse
    {
        $version = ['version' => 1];

        return $this->withHeaders([
            'Sec-CH-UA' => $brands,
            'Sec-Fetch-Site' => 'same-origin',
        ])
            ->post(self::JOURNAL."/artifacts/{$artifactId}/play", $version);
    }

    /**
     * Checks when the sheet on the page of the artifact says the file to play was finished.
     */
    private function assertSheetFinishedAt(string $artifactId, string|null $time): void
    {
        $this->get(self::JOURNAL."/artifacts/{$artifactId}")->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page->where('sheet.playFinishedAt', $time),
        );
    }
}
