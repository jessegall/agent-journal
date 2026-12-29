<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use Domain\Profiles\Http\Pages\ProfileBriefPage;
use Domain\Profiles\Tests\Support\SeedsOwnProfiles;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileBriefPage::class)]
final class ProfileBriefPageTest extends EngineTestCase
{
    use SeedsOwnProfiles;

    public function test_the_brief_of_a_profile_has_its_own_address(): void
    {
        $profile = $this->profile();

        $this->get("/profiles/{$profile->id}/brief")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tab', 'brief')
            ->where('tabs.1.isOpen', true)
            ->where('profile.top.brief', 'Write the code the task asks for.')
            ->etc());
    }
}
