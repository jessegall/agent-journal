<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\ReviewRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Processes\Commands\ReassessSegmentOutput\ReassessSegmentOutputCommand;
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
