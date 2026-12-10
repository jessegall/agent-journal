<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Data\Casts\LowercaseCast;
use App\Drivers\DriverKey;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Dto;

/**
 * What the owner chose for an agent's next start: the driver, the account with the sign-in revision they reviewed,
 * and the model.
 *
 * @deprecated
 */
final class NextStartChoice extends Dto
{
    public function __construct(
        #[Required, Max(64)]
        public readonly DriverKey $driver,
        #[Required, Ulid, WithCast(LowercaseCast::class)]
        public readonly string $accountId,
        #[Required, Min(0)]
        public readonly int $accountRevision,
        #[Required, Max(128)]
        public readonly string $model,
    ) {}

    public function account(): SelectedAccount
    {
        return new SelectedAccount($this->accountId, $this->accountRevision);
    }
}
