<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\TestExtension\Http\Pages\NotesRoleShowPage;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The page of a role shows its profile, with a section of the extension, and saves a change of it.
 */
#[TestSubject(NotesRoleShowPage::class)]
final class NotesRoleShowPageTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_role_is_shown_with_the_section_of_the_extension_and_can_be_renamed(): void
    {
        $this->actor();
        $role = $this->profile(['name' => 'Editor']);
        $show = route('test-notes.roles.show', $role->id);

        $this->get($show)->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->where('profile.top.name', 'Editor')
                ->where('formSections.0.path', 'components/notes/RoleNotes'),
        );

        $this->from($show)->post(route('profiles.update', $role->id), ['name' => 'Proofreader'])->assertRedirect($show);
        $this->assertSame('Proofreader', $this->domain(ProfilesApi::class)->findOrFailById($role->id)->name);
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
