<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\TestExtension\Http\Pages\NotesRoleNewPage;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The page of a new role starts from a profile and names a role where the journal names a profile.
 */
#[TestSubject(NotesRoleNewPage::class)]
final class NotesRoleNewPageTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_form_starts_from_the_profile_the_address_names_and_speaks_of_a_role(): void
    {
        $this->actor();
        $source = $this->profile(['name' => 'Writer', 'brief' => 'Write well.']);

        $this->get(route('test-notes.roles.new', ['from' => $source->id]))->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->where('newProfile.name', 'Writer')
                ->where('newProfile.brief', 'Write well.')
                ->where('words', static fn (Collection $words): bool => $words['profile_reader.type'] === 'Role'),
        );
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
