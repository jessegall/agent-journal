<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use Domain\Integrations\Models\IntegrationAccount;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's connected GitHub account as a page shows it: its login and where its token came from.
 *
 * @deprecated
 */
#[TypeScript]
final class GithubConnectionData extends Data
{
    public function __construct(
        public readonly string $login,
        public readonly string $source,
    ) {}

    public static function fromIntegrationAccount(IntegrationAccount $account): self
    {
        $resource = $account->asResource();

        return new self($resource->login, $resource->source->label());
    }
}
