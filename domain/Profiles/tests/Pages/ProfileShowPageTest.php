<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Support\SafeMarkdown;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Http\Pages\ProfileShowPage;
use Domain\Profiles\ProfilesStore;
use Domain\Profiles\Resources\ProfileResource;
use Inertia\Testing\AssertableInertia;

#[Tests(ProfileShowPage::class)]
final class ProfileShowPageTest extends EngineTestCase
{
    public function test_the_profile_shows_beside_the_list(): void
    {
        $profile = $this->profile();

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('profiles/Index')
            ->where('selectedKey', $profile->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', "Profile {$profile->number}")
            ->where('reader.title', 'Worker')
            ->where('reader.fields.0.value', 'claude')
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf('Write the code the task asks for.'))
            ->where('reader.forms.0.fields.0.value', 'Worker'));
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

        return $this->domain(ProfilesStore::class)->create(CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ]));
    }
}
