<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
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

    #[Override]
    public function offeredAmong(array $values): array
    {
        if ($values === []) {
            return [];
        }

        $offered = array_column($this->options(), 'value');

        return array_values(array_intersect($values, $offered));
    }
}
