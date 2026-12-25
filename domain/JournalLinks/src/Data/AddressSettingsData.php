<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\JournalLinks\Enums\AddressStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where other journals reach this one, and the tunnel that leads them there.
 */
#[TypeScript]
final class AddressSettingsData extends JournalData
{
    /**
     * @param  string  $address
     * @param  AddressStatus  $state
     * @param  Option<string>  $changedAt  since when a tunnel is as it is
     * @param  bool  $isTemporary  whether the tunnel gives another address at its next start
     * @param  string  $chosen  the value of the choice that holds
     * @param  list<TunnelChoiceData>  $choices
     * @param  Option<TunnelSignInData>  $signIn  none without a tunnel
     */
    public function __construct(
        public readonly string $address,
        public readonly AddressStatus $state,
        public readonly Option $changedAt,
        public readonly bool $isTemporary,
        public readonly string $chosen,
        #[DataCollectionOf(TunnelChoiceData::class)]
        public readonly array $choices,
        public readonly Option $signIn,
    ) {}
}
