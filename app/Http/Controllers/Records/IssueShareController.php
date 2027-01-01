<?php

declare(strict_types=1);

namespace App\Http\Controllers\Records;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sharing\Commands\IssueSharedLink\IssueSharedLinkCommand;
use App\Http\Requests\IssueShareRequest;
use App\Http\Responses\PageActionResponder;
use App\Http\Support\SharedRecordGate;
use Illuminate\Http\RedirectResponse;

/**
 * Gives a record its public link, or replaces it.
 */
final readonly class IssueShareController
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
    public function __invoke(IssueShareRequest $request): RedirectResponse
    {
        $this->gate->assertShared($request->reference());

        $answer = $this->commands->dispatch(new IssueSharedLinkCommand($request->reference(), $request->issue()));

        return $this->responder->backWithValue(self::ANSWER, $answer);
    }
}
