<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Models;

use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\PrunesRecords;

#[TestSubject(ScriptTestRun::class)]
final class ScriptTestRunTest extends EngineTestCase
{
    use PrunesRecords;
    use SeedsScripts;

    public function test_old_runs_go_and_the_next_is_numbered_after_the_newest(): void
    {
        $this->actor();

        $script = $this->script();

        foreach (range(1, 4) as $ignored) {
            $this->testRunOf($script, [$this->greetingCase()]);
        }

        $this->pruneKeeping(ScriptTestRun::KEPT, 1);

        $kept = ScriptTestRun::queryUnder(Script::query())->orderBy('number')->pluck('number')->all();

        $this->assertSame([3, 4], $kept);
        $this->assertSame(5, $this->testRunOf($script, [$this->greetingCase()])->number);
    }
}
