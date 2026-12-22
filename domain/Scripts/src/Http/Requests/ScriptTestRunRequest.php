<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use App\Http\Requests\RecordRequest;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptTestRun;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request for a test run of a script: the one it names, or else the newest.
 */
#[Scoped]
final class ScriptTestRunRequest extends RecordRequest
{
    use ParsesOptionalInput;

    /**
     * The test run.
     */
    private const string TEST_RUN = 'testRun';

    /**
     * The script the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Script
    {
        return Script::query()->findOrFail($this->recordId());
    }

    /**
     * The test run to show or to repeat; none while the script has none.
     *
     * @return Option<ScriptTestRun>
     */
    public function testRun(): Option
    {
        $script = $this->record();

        return $this->optionalString(self::TEST_RUN)
            ->map($script->getTestRun(...))
            ->orElse($script->testRuns()->newestFirst()->option());
    }

    /**
     * The route value that holds the script's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'script';
    }
}
