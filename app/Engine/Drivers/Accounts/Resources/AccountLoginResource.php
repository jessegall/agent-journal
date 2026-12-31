<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Accounts\Enums\AccountLoginFailure;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Enums\AccountLoginWait;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A provider login as the add account dialog follows it: its provider and name, how far it came, what it needs the
 * user to do, and why it failed.
 */
#[TypeScript]
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class AccountLoginResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $accountId
     * @param  AccountProvider  $provider
     * @param  AccountLoginStatus  $status
     * @param  Option<string>  $challengeUrl
     * @param  Option<string>  $challengeCode
     * @param  Option<string>  $failure
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<AccountLoginWait>  $waitsFor
     * @param  Option<AccountLoginFailure>  $failureType
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $accountId,
        public readonly AccountProvider $provider,
        public readonly AccountLoginStatus $status,
        public readonly Option $challengeUrl,
        public readonly Option $challengeCode,
        public readonly Option $failure,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $waitsFor,
        public readonly Option $failureType,
    ) {}
}
