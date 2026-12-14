<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Support\SafeMarkdown;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Http\Pages\ProfileShowPage;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;
use Inertia\Testing\AssertableInertia;

#[Tests(ProfileShowPage::class)]
final class ProfileShowPageTest extends EngineTestCase
{
    public function test_the_profile_shows_beside_the_list(): void
    {
        $profile = $this->profile();

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $profile->id)
            ->where('frame.slotComponent.path', 'components/reader/ProfileReader')
            ->where('reader.meta', "Profile {$profile->number}")
            ->where('reader.title', 'Worker')
            ->where('reader.fields.0.value', $profile->program->label())
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf('Write the code the task asks for.'))
            ->where('reader.menu.forms.0.fields.0.value', 'Worker'));
    }

    public function test_what_the_profile_allows_shows_and_fills_its_form(): void
    {
        $this->actor();

        $data = CreateProfileData::from([
            'name' => 'Writer',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write.',
            'access' => [
                'tools' => [
                    'read',
                ],
                'folders' => [
                    'docs',
                ],
            ],
        ]);

        $profile = $this->domain(ProfilesApi::class)->create($data);

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.fields.3.value', 'Reading')
            ->where('reader.fields.5.value', 'docs')
            ->where('reader.menu.forms.0.fields.5.chosen', ['read'])
            ->where('reader.menu.forms.0.fields.7.value', 'docs')
            ->etc());
    }

    public function test_an_unknown_profile_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/profiles/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function profile(): ProfileResource
    {
        $this->actor();

        return $this->domain(ProfilesApi::class)->create(CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ]));
    }
}
