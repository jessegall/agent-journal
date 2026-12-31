<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Shipping;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Jobs\WriteShippedProfiles;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Shipping\ShippedProfiles;
use Domain\Skills\Contracts\SkillsApi;
use Domain\Skills\Jobs\WriteShippedSkills;
use Domain\Skills\SkillFilters;
use Domain\Skills\SkillsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(SkillsDomain::class)]
#[TestSubject(ShippedProfiles::class)]
final class ShippedProfilesTest extends EngineTestCase
{
    public function test_the_functional_designer_brings_the_skill_on_functional_design(): void
    {
        $this->actingOwner();
        $this->app->call([new WriteShippedSkills(), 'handle']);
        $this->app->call([new WriteShippedProfiles(), 'handle']);

        $skill = $this->domain(SkillsApi::class)->findFirst(SkillFilters::shipped('functional-design'))->get();
        $designer = Profile::query()->shippedAs('functional-designer')->sole();

        $this->assertSame([$skill->id], $designer->skill_ids);
        $this->assertSame([], Profile::query()->shippedAs('builder')->sole()->skill_ids);
    }
}
