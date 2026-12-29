<?php

declare(strict_types=1);

namespace Tests\Artifacts;

use App\Http\Controllers\Records\ReturnToShareController;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The way back to sharing one version of an artifact.
 */
#[TestSubject(ReturnToShareController::class)]
final class ReturnToShareControllerTest extends EngineTestCase
{
    use PublishesArtifacts;
    use SeedsAccounts;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_it_leads_every_user_to_the_version_that_was_chosen_and_never_to_one_that_is_missing(): void
    {
        $this->withExceptionHandling();
        $this->actor();
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;
        $this->publish($agent, $id, 0, [$this->index('home'), ['path' => 'screens/home.html', 'text' => '<h1>Home</h1>']]);
        $address = route('records.share-return', ['artifact', $id]);

        $this->get("{$address}?version=1")->assertRedirect(route('artifacts.version', [$id, 1]));
        $this->get("{$address}?version=2")->assertNotFound();
        $this->get($address)->assertSessionHasErrors('version');
        $this->get("{$address}?version=https://elsewhere.example")->assertSessionHasErrors('version');
        $this->get(route('records.share-return', ['artifact', 'missing']).'?version=1')->assertNotFound();

        $this->actingAs($this->newActor())->get("{$address}?version=1")
            ->assertRedirect(route('artifacts.version', [$id, 1]));
    }
}
