<?php

declare(strict_types=1);

namespace App\Accounts\Listeners;

use App\Accounts\Commands\SignInAgain\SignInAgainCommand;
use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Bus\Contracts\Events\Listener;
use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
use App\Resolvers\Shell\ShellReceiptResolver;
use App\Shell\Models\ShellReceipt;
use App\States\Engine\Contracts\Work\CommandReceiptEvent;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\Option;

/**
 * Notifies the page following a sign-in start, by its request key, when the start succeeds or is refused.
 */
final readonly class NotifySignInReceipt implements Listener
{
    /**
     * @param  ShellReceiptResolver<Option<ShellReceipt>>  $receipt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind]
        private ShellReceiptResolver $receipt,

    ) {}

    public function handle(CommandReceiptEvent $receipt): Generator
    {
        if (! $this->isSignInReceipt($receipt)) {
            return;
        }

        $stored = $this->receipt->resolve();

        if ($stored->isDefined()) {
            yield new PageDataChanged(PageData::SignInReceipts, $stored->get()->request_key);
        }
    }

    private function isSignInReceipt(CommandReceiptEvent $receipt): bool
    {
        return in_array($receipt->command, [StartSignInCommand::class, SignInAgainCommand::class], true);
    }
}
