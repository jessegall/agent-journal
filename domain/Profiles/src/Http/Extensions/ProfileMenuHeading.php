<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Extensions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\AgentMenuHeading;
use Domain\Chat\Data\AgentMenuHeadingData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Profiles\Attributes\GrantKey;
use Domain\Profiles\Contracts\ProfileGrant;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Contracts\ToolkitImageContract;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Override;

/**
 * Shows the profile an agent works by at the top of its menu, with what it gives the agent in one line.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ProfileMenuHeading implements AgentMenuHeading
{
    public function __construct(
        private ToolkitsApi $images,
        private Journal $journal,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function headingOf(AgentContract $agent): AgentMenuHeadingData
    {
        $label = __('profiles.menu_heading.label');

        foreach (Profile::query()->offered()->forAgent($agent->actorId)->option() as $found) {
            $profile = $found->asResource();

            return AgentMenuHeadingData::from([
                'icon' => Icon::IdCard,
                'label' => $label,
                'name' => $profile->name,
                'line' => $this->lineOf($agent, $profile),
                'href' => new Some(route('profiles.show', $profile->id)),
            ]);
        }

        return AgentMenuHeadingData::from([
            'icon' => Icon::IdCard,
            'label' => $label,
            'name' => __('profiles.menu_heading.none'),
            'line' => new None(),
            'href' => new None(),
        ]);
    }

    /**
     * What the profile gives the agent, in one line; none when it gives nothing of its own.
     *
     * @param  AgentContract  $agent
     * @param  ProfileResource  $profile
     * @return Option<string>
     */
    private function lineOf(AgentContract $agent, ProfileResource $profile): Option
    {
        $facts = [...$this->placeFactsOf($agent, $profile), ...$this->grantFactsOf($profile)];

        return Option::when($facts !== [], static fn (): string => implode(' · ', $facts));
    }

    /**
     * The image it starts the agent on and how many addresses it opens. An agent on the user's own machine starts on no
     * image and reaches what that machine reaches.
     *
     * @param  AgentContract  $agent
     * @param  ProfileResource  $profile
     * @return list<string>
     */
    private function placeFactsOf(AgentContract $agent, ProfileResource $profile): array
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

        return [...$image, self::countOf(__('profiles.menu_heading.addresses'), $addresses)];
    }

    /**
     * How much it has of each part of the journal that lets a profile allow things one by one, such as secrets.
     *
     * @param  ProfileResource  $profile
     * @return list<string>
     */
    private function grantFactsOf(ProfileResource $profile): array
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
        return __('profiles.menu_heading.count', [
            'label' => $label,
            'count' => count($values),
        ]);
    }
}
