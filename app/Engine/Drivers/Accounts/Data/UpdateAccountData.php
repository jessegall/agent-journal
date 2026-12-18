<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\DeliveryMethod;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The name an account shows under, and for a local account the way a waiting message reaches its owner's program.
 */
final class UpdateAccountData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $label = new Optional(),
        public readonly DeliveryMethod|Optional $deliveryMethod = new Optional(),
    ) {}

    /**
     * The value with only its deliveryMethod given.
     */
    public static function fromDeliveryMethod(DeliveryMethod $deliveryMethod): self
    {
        return self::from(['deliveryMethod' => $deliveryMethod]);
    }
}
