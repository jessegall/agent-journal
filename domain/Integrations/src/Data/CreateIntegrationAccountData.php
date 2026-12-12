<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\IntegrationProvider;
use PhpOption\Option;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * What a new integration account is made with.
 */
final class CreateIntegrationAccountData extends JournalData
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
