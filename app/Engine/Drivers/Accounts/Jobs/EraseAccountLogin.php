<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Erases the login file of an account, once its deletion is saved.
 */
#[Queue('long'), Connection('long')]
final class EraseAccountLogin implements BusMessage, ShouldQueue
{
    public int $tries = 5;

    public function __construct(
        public readonly string $accountId,
        public readonly string $providerKey,
    ) {}

    /**
     * Erases the login; one that is gone already is fine.
     */
    public function handle(LoginFileWriter $logins, AccountProviderRegistry $providers): void
    {
        $logins->erase($this->accountId, $providers->of($this->providerKey));
    }
}
