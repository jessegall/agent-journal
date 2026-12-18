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

    public function test_the_newest_build_of_each_set_of_toolkits_is_the_only_one_read(): void
    {
        $first = str_repeat('1', 64);
        $second = str_repeat('2', 64);

        $this->seedBuild(str_repeat('a', 64), $first);

        $this->travel(5)->minutes();

        $newest = $this->seedBuild(str_repeat('b', 64), $first, str_repeat('e', 64));
        $other = $this->seedBuild(str_repeat('c', 64), $second);

        $ids = ToolkitBuild::query()->forSelections([$first, $second])->newestPerSelection()->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$newest, $other], $ids);
    }
}
