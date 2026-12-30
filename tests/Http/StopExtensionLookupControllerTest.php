<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Extensions\ExtensionFetchNotes;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Options\Some;
use App\Http\Controllers\Settings\StopExtensionLookupController;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopExtensionLookupController::class)]
final class StopExtensionLookupControllerTest extends EngineTestCase
{
    public function test_the_beacon_of_a_page_that_is_left_ends_its_look(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());
        $actorId = $this->actingOwner()->actorId();
        $notes = $this->app->make(ExtensionFetchNotes::class);
        $notes->looking($actorId, RepositoryLink::read('acme/box-labels')->get(), new Some('press-1'));

        $this->post(route('settings.extensions.stop-look'), ['asked' => 'press-1'])->assertNoContent();

        $this->assertTrue($notes->of($actorId)->isEmpty());
    }

    public function test_one_that_names_no_look_is_refused(): void
    {
        $this->actingOwner();
        $this->withExceptionHandling();

        $this->post(route('settings.extensions.stop-look'), [])->assertSessionHasErrors('asked');
    }
}
