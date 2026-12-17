<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use Laravel\Mcp\Request;
use Override;
use PhpOption\None;
use PhpOption\Option;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Optional;

/**
 * What a new integration account is made with.
 */
final class CreateIntegrationAccountData extends JournalData
{
    /**
     * @param  string  $provider
     * @param  Option<string>  $token
     */
    public function __construct(
        public readonly string $provider,
        #[SensitiveParameter, WithCastAndTransformer(OptionCast::class)]
        public readonly Option $token,
        #[Max(64)]
        public readonly string|Optional $approval = new Optional(),
    ) {}

    /**
     * An account without a token yet, at the provider the tool names, or GitHub when it names none.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        $provider = $request->string('provider', IntegrationManifestData::GITHUB)->toString();

        return new self($provider, None::create());
    }
}
