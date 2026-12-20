<?php

declare(strict_types=1);

namespace App\Http\Actions\Contracts;

use App\Engine\Bus\Command;
use App\Http\Exceptions\RecordHidden;
use Illuminate\Http\RedirectResponse;

/**
 * Runs the commands of actions with a policy; a record that is gone meanwhile, or is not the viewer's, is not found.
 */
interface PageCommandDispatcher
{
    /**
     * Runs the command and gives what it gives back.
     *
     * @template T
     *
     * @param  Command<T>  $command
     * @return T
     *
     * @throws RecordHidden
     */
    public function dispatch(Command $command): mixed;

    /**
     * Runs the command and goes back to the page with the notice its action names.
     *
     * @param  Command<mixed>  $command
     * @return RedirectResponse
     *
     * @throws RecordHidden
     */
    public function dispatchAndGoBack(Command $command): RedirectResponse;
}
