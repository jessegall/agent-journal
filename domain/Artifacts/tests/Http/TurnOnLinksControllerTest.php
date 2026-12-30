<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Engine\Settings\Contracts\Settings;
use App\Models\User;
use Domain\Artifacts\Http\Controllers\TurnOnLinksController;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TurnOnLinksController::class)]
final class TurnOnLinksControllerTest extends EngineTestCase
{
    use SharesByLink;

    private string $artifactId;

    private User $owner;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');

        $this->owner = $this->makeOwner($this->actor());

        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($this->owner);
    }

    public function test_an_owner_turns_links_on_and_nobody_else(): void
    {
        $this->withExceptionHandling();
        $address = route('artifacts.links.turn_on', $this->artifactId);
        $settings = $this->app->make(Settings::class);

        $this->signIn($this->newActor());
        $this->post($address, [], ['Sec-Fetch-Site' => 'same-origin'])->assertSessionHasErrors();

        $this->assertFalse($settings->switchOf(ArtifactLink::ON_SETTING));

        $this->signIn($this->owner);
        $this->post($address, [], ['Sec-Fetch-Site' => 'same-origin'])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertTrue($settings->switchOf(ArtifactLink::ON_SETTING));
    }
}
