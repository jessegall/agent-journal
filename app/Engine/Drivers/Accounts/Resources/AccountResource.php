<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Resources;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * An account as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class AccountResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly AccountProvider $provider,
        public readonly string $label,
    ) {}
}
