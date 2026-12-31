<?php

declare(strict_types=1);

namespace App\Http\Actions;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Http\Exceptions\RecordHidden;
use App\Http\Passwords\PasswordRule;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Override;

/**
 * Runs the commands of actions with a policy; a record that is gone meanwhile, or is not the viewer's, is not found.
 */
final readonly class PageCommandDispatcher implements Contracts\PageCommandDispatcher
{
    public function __construct(
        private CommandBus $commands,
        private Request $request,
        private PageActionResponder $responder,
        private PasswordRule $passwords,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dispatch(Command $command): mixed
    {
        $this->passwords->assertCommandConfirmed($this->request, $command);

        try {
            return $this->commands->dispatch($command);
        } catch (ModelNotFoundException|RecordMissing $failure) {
            throw RecordHidden::because($failure);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dispatchAndGoBack(Command $command): RedirectResponse
    {
        $this->dispatch($command);

        return $this->responder->backWithNotice($this->request->string('notice')->toString());
    }
}
