<?php

declare(strict_types=1);

namespace Domain\Secrets\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\CreationOptionData;
use Domain\Profiles\Attributes\GrantKey;
use Domain\Profiles\Contracts\AgentAccessReader;
use Domain\Profiles\Contracts\ProfileGrant;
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

    public function __construct(private AgentAccessReader $profiles, private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return __('secrets.grant.label');
    }

    /**
     * The first secrets of the viewer by name and the chosen ones, since only its owner shares a secret.
     *
     * @param  list<string>  $chosen
     * @return list<CreationOptionData>
     */
    #[Override]
    public function options(array $chosen = []): array
    {
        $actor = $this->current->actor();
        $secrets = Secret::query()->forActor($actor)->byName()->limit(Secret::CHOICE_LIMIT)->get();
        $leftOutIds = array_values(array_diff($chosen, $secrets->modelKeys()));

        if ($leftOutIds !== []) {
            $leftOut = Secret::query()->forActor($actor)->whereKey($leftOutIds)->byName()->get();

            $secrets->push(...$leftOut);
        }

        return $secrets->map(self::optionOf(...))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offeredAmong(array $values): array
    {
        if ($values === []) {
            return [];
        }

        return Secret::query()->forActor($this->current->actor())->whereKey($values)->textsOf('id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function secretIdsFor(string $agentId): array
    {
        return $this->profiles->accessOf($agentId)->grantsOf(self::KEY);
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
