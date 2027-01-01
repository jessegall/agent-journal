<?php

declare(strict_types=1);

namespace App\Http\Controllers\Records;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sharing\Commands\UpdateSharedLink\UpdateSharedLinkCommand;
use App\Http\Requests\UpdateShareRequest;
use App\Http\Responses\PageActionResponder;
use App\Http\Support\SharedRecordGate;
use Illuminate\Http\RedirectResponse;

/**
 * Shows a newer page under the public link of a record.
 */
final readonly class UpdateShareController
{
    public const string ANSWER = 'sharedLink';

    public function __construct(
        private SharedRecordGate $gate,
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Answers beside the page; not found for a record that is hidden or one this person may not share.
     */
    public function __invoke(UpdateShareRequest $request): RedirectResponse
    {
        $this->gate->assertShared($request->reference());

        $answer = $this->commands->dispatch(new UpdateSharedLinkCommand($request->reference(), $request->update()));

        return $this->responder->backWithValue(self::ANSWER, $answer);
    }
}
