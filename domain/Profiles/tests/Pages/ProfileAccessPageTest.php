<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use Domain\Profiles\Http\Pages\ProfileAccessPage;
use Domain\Profiles\Tests\Support\SeedsOwnProfiles;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileAccessPage::class)]
final class ProfileAccessPageTest extends EngineTestCase
{
    use SeedsOwnProfiles;

    public function test_the_access_of_a_profile_has_its_own_address(): void
    {
        $profile = $this->profile();

        $this->get("/profiles/{$profile->id}/access")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tab', 'access')
            ->where('tabs.2.isOpen', true)
            ->where('profile.top.brief', 'Write the code the task asks for.')
            ->etc());
    }
}
