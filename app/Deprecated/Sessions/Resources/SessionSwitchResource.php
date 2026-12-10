<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Resources;

use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Accounts\Resources\AccountResource;
use App\Agents\Models\AgentSession;
use App\Agents\Resources\AgentSessionResource;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A session's requested successor after the previous driver stops.
 *
 * @deprecated
 */
#[TypeScript]
final class SessionSwitchResource extends Resource
{
    /**
     * @param  RelatedResource<AccountResource>  $account
     * @param  RelatedResource<AgentSessionResource>  $session
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $sessionId,
        #[Ulid]
        public readonly string $accountId,
        public readonly DriverKey $driver,
        public readonly string $model,
        public readonly string $effort,
        #[RelatedResourceOf(Account::class)]
        public readonly RelatedResource $account = new RelatedResource(),
        #[RelatedResourceOf(AgentSession::class)]
        public readonly RelatedResource $session = new RelatedResource(),
    ) {}
}
