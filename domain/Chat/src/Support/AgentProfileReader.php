<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Data\ChatAgentProfileData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Profiles\Attributes\GrantKey;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Contracts\ProfileGrant;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfileFilters;
use Domain\Toolkits\Contracts\ToolkitImageContract;
use Domain\Toolkits\Contracts\ToolkitsApi;

/**
 * Reads the profile an agent works by, with what it gives the agent in one line.
 */
final readonly class AgentProfileReader
{
    public function __construct(
        private ProfilesApi $profiles,
        private ToolkitsApi $images,
        private Journal $journal,
    ) {}

    /**
     * The profile of the agent, or that it has none.
     */
    public function profileOf(AgentContract $agent): ChatAgentProfileData
    {
        $profiles = $this->profiles->findMany(ProfileFilters::forAgent($agent->actorId));

        foreach ($profiles as $profile) {
            return new ChatAgentProfileData(
                $profile->name,
                $this->lineOf($agent, $profile),
                new Some(route('profiles.show', $profile->id)),
            );
        }

        return new ChatAgentProfileData(__('chat.agent_profile.none'), new None(), new None());
    }

    /**
     * What the profile gives the agent, in one line; none when it gives nothing of its own.
     *
     * @param  AgentContract  $agent
     * @param  ProfileContract  $profile
     * @return Option<string>
     */
    private function lineOf(AgentContract $agent, ProfileContract $profile): Option
    {
        $facts = [...$this->placeFactsOf($agent, $profile), ...$this->grantFactsOf($profile)];

        return Option::when($facts !== [], static fn (): string => implode(' · ', $facts));
    }

    /**
     * The image it starts the agent on and how many addresses it opens. An agent on the user's own machine starts on no
     * image and reaches what that machine reaches.
     *
     * @param  AgentContract  $agent
     * @param  ProfileContract  $profile
     * @return list<string>
     */
    private function placeFactsOf(AgentContract $agent, ProfileContract $profile): array
    {
        if (! $agent->worksInAgentContainer) {
            return [];
        }

        $image = $profile->toolkitImageId
            ->flatMap($this->images->findById(...))
            ->map(static fn (ToolkitImageContract $image): string => $image->name);

        $addresses = $profile->addressLabels();

        if ($addresses === []) {
            return [...$image];
        }

        return [...$image, self::countOf(__('chat.agent_profile.addresses'), $addresses)];
    }

    /**
     * How much it has of each part of the journal that lets a profile allow things one by one, such as secrets.
     *
     * @param  ProfileContract  $profile
     * @return list<string>
     */
    private function grantFactsOf(ProfileContract $profile): array
    {
        $facts = [];

        foreach ($this->journal->extensions()->implementing(ProfileGrant::class)->all() as $grant) {
            $chosen = $profile->grantsOf($grant->attribute(GrantKey::class)->key);

            if ($chosen !== []) {
                $facts[] = self::countOf($grant->make()->label(), $chosen);
            }
        }

        return $facts;
    }

    /**
     * The label with how many there are.
     *
     * @param  string  $label
     * @param  list<string>  $values
     * @return string
     */
    private static function countOf(string $label, array $values): string
    {
        return __('chat.agent_profile.count', [
            'label' => $label,
            'count' => count($values),
        ]);
    }
}
