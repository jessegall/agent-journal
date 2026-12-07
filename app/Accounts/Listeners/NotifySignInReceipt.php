<?php

declare(strict_types=1);

namespace App\Accounts\Listeners;

use App\Accounts\Commands\SignInAgain\SignInAgainCommand;
use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Bus\Contracts\Events\Listener;
use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
use App\Resolvers\Shell\ShellReceiptResolver;
use App\States\Engine\Contracts\Work\CommandReceiptEvent;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

/**
 * Notifies the page following a sign-in start, by its request key, when the start succeeds or is refused.
 */
final readonly class NotifySignInReceipt implements Listener
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShellReceiptResolver $receipt,

    ) {}

    public function handle(CommandReceiptEvent $receipt): Generator
    {
        if (! $this->isSignInReceipt($receipt)) {
            return;
        }

        foreach ($this->receipt->readableKeysFor([$receipt->receiptId])->resolve() as $requestKey) {
            yield new PageDataChanged(PageData::SignInReceipts, $requestKey);
        }
    }

    private function isSignInReceipt(\App\States\Engine\Contracts\Work\CommandReceiptEvent $receipt): bool
    {
        return in_array($receipt->command, [StartSignInCommand::class, SignInAgainCommand::class], true);
    }
}
