<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Actions\Concerns\OffersAmongOptions;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Profiles\Attributes\GrantKey;
use Domain\Profiles\Contracts\ProfileGrant;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * The actions that only read, which the agents of a profile do without asking.
 */
#[GrantKey(self::KEY)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ReadActionsGrant implements ProfileGrant
{
    use OffersAmongOptions;

    /**
     * The name of the grant.
     */
    public const string KEY = 'integrationReads';

    public function __construct(private ActionOptionReader $actions) {}

    #[Override]
    public function label(): string
    {
        return __('integrations.grants.reads.label');
    }

    #[Override]
    public function options(array $chosen = []): array
    {
        return $this->actions->options(static fn (IntegrationActionData $action): bool => $action->isRead);
    }
}
