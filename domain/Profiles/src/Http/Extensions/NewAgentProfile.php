<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Extensions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\NewAgentChoice;
use Domain\Chat\Data\NewAgentChoiceData;
use Domain\Chat\Data\NewAgentOptionData;
use Domain\Core\Agents\Dto\AgentChoice;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * The profile the agent of a new chat works by, which brings its driver, model and effort.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class NewAgentProfile implements NewAgentChoice
{
    /**
     * The most profiles to choose from.
     */
    private const int LIMIT = 100;

    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'profile';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function order(): int
    {
        return 10;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offer(): NewAgentChoiceData
    {
        $profiles = Profile::query()->offered()->mainAgentFirst()->limit(self::LIMIT)->get();
        $shipped = $profiles->first(static fn (Profile $profile): bool => $profile->asResource()->isShippedDefault());

        return NewAgentChoiceData::from([
            'key' => $this->key(),
            'label' => __('profiles.menu_heading.label'),
            'emptyLabel' => __('profiles.new_agent_profile.empty'),
            'options' => $profiles->map(self::optionOf(...))->values()->all(),
            'start' => Option::fromValue($shipped)->map(static fn (Profile $profile): string => $profile->id),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runsOn(string $value): Option
    {
        $profile = Profile::query()->offered()->findOrFail($value);

        return new Some(new AgentChoice($profile->driver, $profile->model, $profile->effort));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function giveTo(string $agentActorId, string $value): void
    {
        $this->commands->dispatch(new AddProfileAgentCommand($value, $agentActorId));
    }

    /**
     * The option of a profile.
     */
    private static function optionOf(Profile $profile): NewAgentOptionData
    {
        return NewAgentOptionData::from([
            'value' => $profile->id,
            'label' => $profile->name,
            'driver' => new Some($profile->driver->key()),
            'model' => new Some($profile->model),
            'effort' => new Some($profile->effort),
        ]);
    }
}
