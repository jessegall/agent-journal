<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Scripts\Models\ScriptTestRun;

/**
 * A request about one test run of a script: the one it names, or else the newest.
 */
abstract class ScriptRunSelectionRequest extends ScriptRequest
{
    use ParsesOptionalInput;

    /**
     * The test run.
     */
    private const string TEST_RUN = 'testRun';

    /**
     * The test run to show or to repeat; none while the script has none.
     *
     * @return Option<ScriptTestRun>
     */
    final public function testRun(): Option
    {
        $script = $this->record();

        return $this->optionalString(self::TEST_RUN)
            ->map($script->getTestRun(...))
            ->orElse($script->testRuns()->newestFirst()->option());
    }
}
