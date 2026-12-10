<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Listeners;

use App\Deprecated\Accounts\Commands\SignInAgain\SignInAgainCommand;
use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Events\PageDataChanged;
use App\Deprecated\Resolvers\Shell\ShellReceiptResolver;
use App\Deprecated\Shell\Models\ShellReceipt;
use App\Deprecated\States\Engine\Contracts\Work\CommandReceiptEvent;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\Option;

/**
 * Notifies the page following a sign-in start, by its request key, when the start succeeds or is refused.
 *
 * @deprecated
 */
final readonly class NotifySignInReceipt implements Listener
{
    /**
     * @param  ShellReceiptResolver<Option<ShellReceipt>>  $receipt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ShellReceiptResolver $receipt,

    ) {}

    public function handle(CommandReceiptEvent $receipt): Generator
    {
        if (! $this->isSignInReceipt($receipt)) {
            return;
        }

        $stored = $this->receipt->byId($receipt->receiptId)->resolve();

        if ($stored->isDefined()) {
            yield new PageDataChanged(PageData::SignInReceipts, $stored->get()->request_key);
        }
    }

    private function isSignInReceipt(CommandReceiptEvent $receipt): bool
    {
        return in_array($receipt->command, [StartSignInCommand::class, SignInAgainCommand::class], true);
    }
}
