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
    public function emptyText(): string
    {
        return __('integrations.grants.empty');
    }

    #[Override]
    public function hint(): string
    {
        return __('integrations.grants.asks.hint');
    }

    #[Override]
    public function options(): array
    {
        return $this->actions->options(static fn (): bool => true);
    }
}
