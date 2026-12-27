<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use Domain\Scripts\Http\Controllers\RepeatScriptTestRunController;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RepeatScriptTestRunController::class)]
final class RepeatScriptTestRunControllerTest extends EngineTestCase
{
    use SeedsScripts;

    public function test_the_cases_of_the_chosen_run_go_through_again(): void
    {
        $this->actor();

        $script = $this->script();
        $first = $this->testRunOf($script, [$this->greetingCase(), $this->failingCase()]);

        $this->testRunOf($script, [$this->greetingCase()]);

        $uri = route('scripts.test-runs.store', [
            'script' => $script->id,
            'testRun' => $first->id,
        ]);

        $this->post($uri)->assertRedirect(route('scripts.test', $script->id));

        $latest = Script::query()->findOrFail($script->id)->testRuns()->newestFirst()->firstOrFail();

        $this->assertSame(3, $latest->number);
        $this->assertCount(2, $latest->results);
    }

    public function test_a_script_without_a_run_has_none_to_repeat(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->post(route('scripts.test-runs.store', ['script' => $this->script()->id]))->assertNotFound();
    }
}
