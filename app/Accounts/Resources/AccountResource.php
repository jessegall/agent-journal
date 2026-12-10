<?php

declare(strict_types=1);

namespace App\Accounts\Resources;

use App\Accounts\Enums\SignInMethod;
use App\Drivers\DriverKey;
use App\Sessions\Resources\SessionSwitchResource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An account as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class AccountResource extends Resource
{
    /**
     * @param  Collection<int, SessionSwitchResource>  $sessionSwitches
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly DriverKey $driver,
        public readonly string $label,
        public readonly int $nameRevision,
        public readonly SignInMethod $signInMethod,
        public readonly string|null $startModel,
        public readonly string|null $startEffort,
        public readonly bool $isStartDefault,
        public readonly CarbonImmutable $createdAt,
        public readonly CarbonImmutable $updatedAt,
        #[Hidden]
        public readonly string $loginFolder,
        #[DataCollectionOf(SessionSwitchResource::class)]
        public readonly Collection $sessionSwitches = new Collection(),
    ) {}
}
