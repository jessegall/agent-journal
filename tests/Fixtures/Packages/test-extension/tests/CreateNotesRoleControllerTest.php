<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\TestExtension\Http\Controllers\CreateNotesRoleController;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The form of a new role makes the profile under it, and refuses one without a name.
 */
#[TestSubject(CreateNotesRoleController::class)]
final class CreateNotesRoleControllerTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_a_role_is_made_from_the_form_and_its_page_is_opened(): void
    {
        $this->actor();
        $source = $this->profile();

        $response = $this->post(route('test-notes.roles.store'), [
            'name' => 'Editor',
            'driver' => $source->driver->key(),
            'model' => $source->model,
            'brief' => 'Edit.',
        ]);

        $role = Profile::query()->offered()->newestNumberFirst()->firstOrFail();
        $this->assertSame('Editor', $role->name);
        $response->assertRedirect(route('test-notes.roles.show', $role->id));
    }

    public function test_a_role_without_a_name_is_refused(): void
    {
        $this->actor();
        $source = $this->profile();

        $this->withExceptionHandling()->post(route('test-notes.roles.store'), [
            'name' => '',
            'driver' => $source->driver->key(),
            'model' => $source->model,
            'brief' => 'Edit.',
        ])->assertSessionHasErrors('name');

        $this->assertSame(1, Profile::query()->offered()->count());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
