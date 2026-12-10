<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Http\Pages\ProfilesIndexPage;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Resources\ProfileResource;
use Inertia\Testing\AssertableInertia;

#[Tests(ProfilesIndexPage::class)]
final class ProfilesIndexPageTest extends EngineTestCase
{
    public function test_the_profiles_show_newest_number_first(): void
    {
        $this->profile();
        $newest = $this->profile();

        $this->get('/profiles')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('profiles/Index')
            ->where('frame.title', 'Profiles')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    private function profile(): ProfileResource
    {
        return $this->domain(ProfilesDomain::class)->create($this->actor(), new CreateProfileData('Worker', 'claude', 'sonnet', 'Write the code the task asks for.'));
    }
}
