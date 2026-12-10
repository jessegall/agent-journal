<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\ReviewRequest;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Processes\Commands\ReassessSegmentOutput\ReassessSegmentOutputCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class ReassessSegmentOutputPageController
{
    #[DispatchesCommand(ReassessSegmentOutputCommand::class)]
    public function __invoke(ReviewRequest $form, ReviewResponder $review): RedirectResponse
    {
        $runId = (string) $form->route('run');
        $segmentRunId = (string) $form->route('segment');

        return $review->run(new ReassessSegmentOutputCommand($runId, $segmentRunId));
    }
}
