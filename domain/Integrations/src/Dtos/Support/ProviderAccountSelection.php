<?php

declare(strict_types=1);

namespace Domain\Integrations\Dtos\Support;

use App\Deprecated\Actors\ActorReference;
use Domain\Integrations\Enums\IntegrationProvider;

/**
 * The integration account a caller asks for: its owner and its provider.
 *
 * @deprecated
 */
final readonly class ProviderAccountSelection
{
    public function __construct(public ActorReference $actor, public IntegrationProvider $provider) {}
}
