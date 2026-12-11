<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Listeners;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Models\User;
use Domain\Profiles\Listeners\CreateShippedProfiles;
use Domain\Profiles\ProfilesStore;

#[Tests(CreateShippedProfiles::class)]
final class CreateShippedProfilesTest extends EngineTestCase
{
    public function test_the_first_user_gets_the_shipped_profiles_once(): void
    {
        User::createFirst('Ada', 'ada@example.com', 'secret-words');
        User::createFirst('Grace', 'grace@example.com', 'secret-words');

        $names = $this->domain(ProfilesStore::class)->listQuery()->get()->pluck('name')->sort()->values()->all();

        $this->assertSame([ProfilesStore::DEFAULT_PROFILE, 'Researcher', 'Reviewer'], $names);
    }
}
