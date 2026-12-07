<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Profiles\Http\Pages\Profiles\Script\ProfileScriptPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the script editor of one profile; a user it is hidden from is refused.
 */
#[TestsRoute('GET', 'scripts.profile-script')]
final class ProfileScriptControllerProfileScriptGetTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class);
    }

    public function test_the_script_result_uses_the_profile_in_the_route(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $journal->get('scripts.profile-script', ['profile' => 'draft-test'], ['profile' => 'ignored'])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(ProfileScriptPage::COMPONENT)
                ->where('profile', 'draft-test')
                ->missing('script')
                ->has('texts.loading')
                ->has('saveForm.sendLabel')
                ->has('saveTemplateForm.sendLabel')
                ->has('loadTemplateForm.sendLabel')
                ->has('editorPanels')
                ->missing('scriptEditorChat')
                ->loadDeferredProps(fn (AssertableInertia $loaded) => $loaded
                    ->where('script.draft.profile', 'draft-test')
                    ->has('script.language')));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters([
                'profile' => 'draft-test',
            ])
            ->hiddenFrom('Member');
    }
}
