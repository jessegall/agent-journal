<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Attributes\GrantKey;
use Domain\Profiles\Contracts\ProfileGrant;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * The actions the agents of a profile prepare, and the owner of the integration allows one by one.
 */
#[GrantKey(self::KEY)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ActionApprovalGrant implements ProfileGrant
{
    /**
     * The name of the grant.
     */
    public const string KEY = 'integrationAsks';

    public function __construct(private ActionOptionReader $actions) {}

    #[Override]
    public function label(): string
    {
        return __('integrations.grants.asks.label');
    }

    #[Override]
    public function options(array $chosen = []): array
    {
        return $this->actions->options(static fn (): bool => true);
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
