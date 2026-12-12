<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Scripts\Commands\CreateScriptTestRun\CreateScriptTestRunCommand;
use Domain\Scripts\Data\CreateScriptTestRunData;
use Domain\Scripts\Http\Requests\ScriptTestRunRequest;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Runs the cases of a test run again on the script's working copy as it is now, and goes to the script, which shows the
 * new run.
 */
final readonly class RepeatScriptTestRunController
{
    private const string DONE = 'Test run again.';

    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    /**
     * Makes the new test run; not found while the script has none to repeat.
     */
    public function __invoke(ScriptTestRunRequest $request): RedirectResponse
    {
        $run = $request->testRun()->getOrThrow(new NotFoundHttpException());
        $data = CreateScriptTestRunData::from(['cases' => $run->cases()]);

        $this->commands->dispatch(new CreateScriptTestRunCommand($run->script_id, $data));

        $address = route('scripts.test', $run->script_id);

        return $this->responder->redirectWithNotice($address, self::DONE);
    }
}
