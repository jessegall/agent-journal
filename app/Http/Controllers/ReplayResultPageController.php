<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\ReviewRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Processes\Commands\ReplayResult\ReplayResultCommand;
use Illuminate\Http\RedirectResponse;

final readonly class ReplayResultPageController
{
    #[DispatchesCommand(ReplayResultCommand::class)]
    public function __invoke(ReviewRequest $form, ReviewResponder $review): RedirectResponse
    {
        return $review->run(new ReplayResultCommand((string) $form->route('segment')));
    }
}
