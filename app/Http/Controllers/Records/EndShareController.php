<?php

declare(strict_types=1);

namespace App\Http\Controllers\Records;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sharing\Commands\EndSharedLink\EndSharedLinkCommand;
use App\Http\Requests\EndShareRequest;
use App\Http\Responses\PageActionResponder;
use App\Http\Support\SharedRecordGate;
use Illuminate\Http\RedirectResponse;

/**
 * Ends the public link of a record.
 */
final readonly class EndShareController
{
    public const string ANSWER = 'sharedLinkEnd';

    public function __construct(
        private SharedRecordGate $gate,
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Answers beside the page; not found for a record that is hidden or one this person may not share.
     */
    public function __invoke(EndShareRequest $request): RedirectResponse
    {
        $this->gate->assertShared($request->reference());

        $answer = $this->commands->dispatch(new EndSharedLinkCommand($request->reference(), $request->generation()));

        return $this->responder->backWithValue(self::ANSWER, $answer);
    }
}
