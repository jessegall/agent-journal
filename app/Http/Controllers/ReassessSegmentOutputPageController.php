<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\ReviewRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Processes\Commands\ReassessSegmentOutput\ReassessSegmentOutputCommand;
use Illuminate\Http\RedirectResponse;

final readonly class ReassessSegmentOutputPageController
{
    #[DispatchesCommand(ReassessSegmentOutputCommand::class)]
    public function __invoke(ReviewRequest $form, ReviewResponder $review): RedirectResponse
    {
        return $review->run(new ReassessSegmentOutputCommand((string) $form->route('segment')));
    }
}
