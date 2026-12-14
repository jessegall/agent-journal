<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\IntegrationProvider;
use Laravel\Mcp\Request;
use Override;
use PhpOption\None;
use PhpOption\Option;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * What a new integration account is made with.
 */
final class CreateIntegrationAccountData extends JournalData
{
    /**
     * @param  IntegrationProvider  $provider
     * @param  Option<string>  $token
     */
    public function __construct(
        public readonly IntegrationProvider $provider,
        #[SensitiveParameter, WithCastAndTransformer(OptionCast::class)]
        public readonly Option $token,
    ) {}

    /**
     * An account without a token yet, at the provider the tool names, or GitHub when it names none.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        $provider = $request->string('provider', IntegrationProvider::Github->value)->toString();

        return new self(IntegrationProvider::from($provider), None::create());
    }
}
