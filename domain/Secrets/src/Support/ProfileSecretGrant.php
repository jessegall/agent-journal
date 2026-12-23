<?php

declare(strict_types=1);

namespace Domain\Secrets\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\CreationOptionData;
use Domain\Profiles\Attributes\GrantKey;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Contracts\ProfileGrant;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfileFilters;
use Domain\Profiles\ProfilesDomain;
use Domain\Secrets\Contracts\SecretShare;
use Domain\Secrets\Models\Secret;
use Override;

/**
 * The secrets a user shares with a profile: each of its agents can use them in any command.
 */
#[GrantKey(self::KEY)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ProfileSecretGrant implements ProfileGrant, SecretShare
{
    /**
     * The name of the grant.
     */
    public const string KEY = 'secrets';

    public function __construct(private ProfilesApi $profiles, private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return __('secrets.grant.label');
    }

    /**
     * The secrets of the viewer, since only its owner shares a secret.
     */
    #[Override]
    public function options(): array
    {
        $secrets = Secret::query()->forActor($this->current->actor())->byName()->get();

        return $secrets->map(self::optionOf(...))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function secretIdsFor(string $agentId): array
    {
        return $this->profiles->findMany(ProfileFilters::forAgent($agentId))
            ->flatMap(static fn (ProfileContract $profile): array => $profile->grantsOf(self::KEY))
            ->values()
            ->all();
    }

    /**
     * The secret as a choice, by its name.
     */
    private static function optionOf(Secret $secret): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => $secret->id,
            'label' => $secret->name,
        ]);
    }
}
