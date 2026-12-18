<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A provider login as the add account dialog follows it: its provider and name, how far it came, what it needs the
 * user to do, and why it failed.
 */
#[TypeScript]
#[MapInputName(SnakeCaseMapper::class)]
final class AccountLoginResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     * @param  AccountLoginStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $challengeUrl
     * @param  Option<string>  $challengeCode
     * @param  Option<string>  $failure
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorId,
        public readonly AccountProvider $provider,
        public readonly AccountLoginStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $challengeUrl = new None(),
        public readonly Option $challengeCode = new None(),
        public readonly Option $failure = new None(),
    ) {}
}
