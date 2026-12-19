<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Laravel\Mcp\Request;
use Override;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * What a new integration account is made with.
 */
final class CreateIntegrationAccountData extends CommandData
{
    /**
     * @param  string  $provider
     * @param  Option<string>  $token
     * @param  string|Optional  $approval
     */
    public function __construct(
        public readonly string $provider,
        #[SensitiveParameter]
        public readonly Option $token = new None(),
        #[Max(64)]
        public readonly string|Optional $approval = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $provider
     * @param  string|Option<string>|null  $token
     * @param  string|Optional  $approval
     * @return static
     */
    public static function new(
        string $provider,
        string|Option|null $token = null,
        string|Optional $approval = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * An account without a token yet, at the provider the tool names, or GitHub when it names none.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        $provider = $request->string('provider', IntegrationManifestData::GITHUB)->toString();

        return new self($provider);
    }
}
