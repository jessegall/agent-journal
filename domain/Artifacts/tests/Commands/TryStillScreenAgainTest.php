<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Commands\TryStillScreenAgain\TryStillScreenAgainCommand;
use Domain\Artifacts\Enums\ScreenFault;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Events\ArtifactScreenTriedAgain;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Tests\Support\FakesStillContainer;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(TryStillScreenAgainCommand::class)]
final class TryStillScreenAgainTest extends EngineTestCase
{
    use FakesStillContainer;
    use PublishesArtifacts;
    use SeedsAccounts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    #[WritesRecords('a screen that three lost workers left given up')]
    public function test_a_screen_that_was_given_up_is_made_again(): void
    {
        [, $artifact, $screen] = $this->publishedScreen();
        $this->leave($screen, ScreenFault::KeptFailing);

        $this->recordEvents();

        $this->dispatch(new TryStillScreenAgainCommand($artifact->id, $screen->id));

        $made = ArtifactScreen::query()->findOrFail($screen->id);

        $this->assertSame(ScreenState::Shown, $made->state);
        $this->assertSame(0, $made->getAttribute('times_given_back'));
        $this->assertCount(2, $this->containers);
        $this->assertRaised(ArtifactScreenTriedAgain::class);
    }

    #[WritesRecords('a screen its writer refused')]
    public function test_a_screen_that_was_refused_for_what_it_holds_is_left(): void
    {
        [, $artifact, $screen] = $this->publishedScreen();
        $this->leave($screen, ScreenFault::Stopped);

        $this->dispatch(new TryStillScreenAgainCommand($artifact->id, $screen->id));

        $this->assertSame(ScreenState::NotShown, ArtifactScreen::query()->findOrFail($screen->id)->state);
        $this->assertCount(1, $this->containers);
    }

    /**
     * An agent, its artifact with one screen and that screen.
     *
     * @return array{Actor, Artifact, ArtifactScreen}
     */
    private function publishedScreen(): array
    {
        $this->fakeStillContainer();
        $this->actor();
        $agent = $this->agentActor();
        $artifact = $this->artifactOf($agent);

        $this->publish($agent, $artifact->id, 0, [
            $this->index('home'),
            ['path' => 'screens/home.html', 'text' => '<h1>Home</h1>'],
        ]);

        return [$agent, $artifact, ArtifactScreen::query()->where('name', 'home')->sole()];
    }

    /**
     * Leaves the screen not shown for the fault.
     */
    private function leave(ArtifactScreen $screen, ScreenFault $fault): void
    {
        ArtifactScreen::query()->whereKey($screen->id)->update([
            'state' => ScreenState::NotShown,
            'reason' => $fault->value,
            'rules' => null,
            'file_digest' => null,
            'times_given_back' => ArtifactScreen::TRY_LIMIT,
        ]);
    }
}
