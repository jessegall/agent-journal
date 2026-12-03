<?php

declare(strict_types=1);

namespace App\Accounts\Listeners;

use App\Accounts\Commands\SignInAgain\SignInAgainCommand;
use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Bus\Contracts\Events\Listener;
use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
use App\States\Engine\Contracts\Work\CommandReceiptEvent;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Notifies sign-in readers when a start succeeds or is refused.
 */
final readonly class NotifySignInReceipts implements Listener
{
    public function __construct(private Dispatcher $events) {}

    public function handle(CommandReceiptEvent $receipt): void
    {
        if (in_array($receipt->command, [StartSignInCommand::class, SignInAgainCommand::class], true)) {
            $this->events->dispatch(new PageDataChanged(PageData::SignInReceipts));
        }
    }
}
