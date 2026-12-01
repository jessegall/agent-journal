<?php

declare(strict_types=1);

namespace App\Connections\Data;

use App\Connections\Integrations\Enums\IntegrationAccountAction;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Models\Connections\IntegrationRevocation;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of the owner's connected accounts: its service, the instance it was connected at, its provider label, where it
 * stands, why when it needs the owner, whether a remote cleanup still waits, and what the owner may do with it now.
 * It carries no secret and nothing the provider wrote but the account's own label.
 */
#[TypeScript]
final class IntegrationAccountData extends Data
{
    /**
     * @param  list<IntegrationAccountAction>  $actions
     */
    public function __construct(
        public readonly string $id,
        public readonly string $provider,
        public readonly string $instance,
        public readonly string $label,
        public readonly IntegrationAccountStatus $status,
        public readonly int $generation,
        public readonly string $reason,
        public readonly bool $isCleanupPending,
        public readonly array $actions,
        // Whether it holds the token of the GitHub CLI on the owner's machine, which disconnecting never signs out.
        public readonly bool $isFromGithubCli = false,
    ) {}

    public static function fromAccount(IntegrationAccount $account, IntegrationApplication $application): self
    {
        $isCleanupPending = IntegrationRevocation::hasPendingOfAccount($account->id);

        return new self(
            $account->id,
            $application->provider,
            $application->canonical_base,
            $account->label,
            $account->status,
            $account->generation,
            (string) $account->reason,
            $isCleanupPending,
            $account->status->actions($isCleanupPending),
            $application->isFromGithubCli(),
        );
    }
}
