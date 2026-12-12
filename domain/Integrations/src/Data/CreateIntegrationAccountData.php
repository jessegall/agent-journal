<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Casts\OptionCast;
use Domain\Integrations\Enums\IntegrationProvider;
use PhpOption\Option;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Data;

/**
 * What a new integration account is made with.
 */
final class CreateIntegrationAccountData extends Data
{
    /**
     * @param  Option<string>  $token
     */
    public function __construct(
        public readonly IntegrationProvider $provider,
        #[SensitiveParameter, WithCastAndTransformer(OptionCast::class)]
        public readonly Option $token,
    ) {}
}
