<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Http\Requests\PreviewCheckRequest;
use Domain\Automation\Support\CheckRunnerRegistry;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Tries a check from the editor without running an automation action.
 */
final readonly class PreviewCheckController
{
    public function __construct(private CurrentActor $current, private CheckRunnerRegistry $checks) {}

    /**
     * The result of the check visible to the person running it.
     */
    public function __invoke(PreviewCheckRequest $request): CheckResultData
    {
        $trigger = $request->trigger();
        $actor = $this->current->actor();

        if (! $this->checks->allows($actor, $trigger)) {
            throw new AuthorizationException();
        }

        return $this->checks->run($actor, $trigger);
    }
}
