<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Http\Requests\TaskActionRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class BlockTaskPageController
{
    #[DispatchesCommand(BlockTaskCommand::class)]
    public function __invoke(TaskActionRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new BlockTaskCommand($request->taskId(), $request->expectedRunNumber(), $request->reason()));

        return $responses->back();
    }
}
