<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Models;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\SeedsToolkitBuilds;

#[Tests(ToolkitBuild::class)]
final class ToolkitBuildScopesTest extends EngineTestCase
{
    use SeedsToolkitBuilds;

    public function test_the_newest_build_of_each_profile_is_the_only_one_read(): void
    {
        $this->seedSelection('profile-1', []);
        $this->seedSelection('profile-2', []);

        $this->seedBuild('profile-1', str_repeat('a', 64));

        $this->travel(5)->minutes();

        $newest = $this->seedBuild('profile-1', str_repeat('b', 64), str_repeat('e', 64));
        $other = $this->seedBuild('profile-2', str_repeat('c', 64));

        $ids = ToolkitBuild::query()->forProfiles(['profile-1', 'profile-2'])->newestPerProfile()->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$newest, $other], $ids);
    }
}
