<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Resources;

use App\Casts\OptionCast;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A provider login as the add account dialog follows it: its provider and name, how far it came, what it asks the
 * user to do, and why it failed.
 */
#[TypeScript]
#[MapInputName(SnakeCaseMapper::class)]
final class AccountLoginResource extends Resource
{
    /**
     * @param  Option<string>  $challengeUrl
     * @param  Option<string>  $challengeCode
     * @param  Option<string>  $failure
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly AccountProvider $provider,
        public readonly string $label,
        public readonly AccountLoginStatus $status,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $challengeUrl,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $challengeCode,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $failure,
    ) {}
}
