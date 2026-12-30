<?php

declare(strict_types=1);

namespace Tests\Engine\Help;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;
use Tests\Support\ExtensionGuide\GuideCheck;
use Tests\Support\TimeLimits\TimeLimit;

#[WalkerTest]
#[TimeLimit(seconds: 30, reason: 'The guide is judged against every class of the journal.')]
final class ExtensionGuideTest extends EngineTestCase
{
    public function test_everything_the_guide_names_is_there(): void
    {
        $this->assertSame([], $this->check()->misses());
    }

    public function test_the_fields_and_places_the_guide_gives_a_plugin_are_read(): void
    {
        $this->assertSame([], $this->check()->pluginMisses());
    }

    private function check(): GuideCheck
    {
        return new GuideCheck(base_path(), new Filesystem(), $this->app->make(Kernel::class));
    }
}
