<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\TestExtension\Http\Controllers\DeleteNotesRoleController;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The delete of a role deletes the profile under it, and answers nothing for a role that is not there.
 */
#[TestSubject(DeleteNotesRoleController::class)]
final class DeleteNotesRoleControllerTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_a_deleted_role_leads_back_to_the_notes(): void
    {
        $this->actor();
        $role = $this->profile();

        $this->post(route('test-notes.roles.destroy', $role->id))->assertRedirect(route('test-notes.index'));

        $this->assertFalse(Profile::query()->offered()->whereKey($role->id)->exists());
    }

    public function test_a_role_that_is_not_there_is_not_found(): void
    {
        $this->actor();
        $role = $this->profile();

        $missing = route('test-notes.roles.destroy', '01hzzzzzzzzzzzzzzzzzzzzzzz');

        $this->withExceptionHandling()->post($missing)->assertNotFound();

        $this->assertTrue(Profile::query()->offered()->whereKey($role->id)->exists());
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
