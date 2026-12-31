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
use App\Engine\Drivers\Dto\AgentChoice;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Support\ProfileRunsOn;
use Override;
use Domain\Profiles\Events\ProfileEvent;
use App\Engine\Drivers\Accounts\Events\AccountListEvent;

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

    public function __construct(private CommandBus $commands, private ProfileRunsOn $runsOn) {}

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
        $shipped = $profiles->first(static fn (Profile $profile): bool => $profile->isShippedDefault());

        return NewAgentChoiceData::from([
            'key' => $this->key(),
            'label' => __('profiles.menu_heading.label'),
            'emptyLabel' => __('profiles.new_agent_profile.empty'),
            'options' => $profiles->map($this->optionOf(...))->values()->all(),
            'start' => Option::fromValue($shipped)->map(static fn (Profile $profile): string => $profile->id),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [ProfileEvent::class, AccountListEvent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runsOn(string $value): Option
    {
        $profile = Profile::query()->offered()->findOrFail($value);

        return new Some($profile->asResource()->agentChoice());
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
     * The option of a profile, on the driver its agents run on now; only its name and line when the user has no driver.
     */
    private function optionOf(Profile $profile): NewAgentOptionData
    {
        $option = [
            'value' => $profile->id,
            'label' => $profile->name,
            'line' => $profile->description,
        ];

        foreach ($this->runsOn->driverOf($profile) as $driver) {
            $choice = $this->runsOn->choiceOf($profile, $driver);
            $models = $driver->models();

            $option['driver'] = $driver->key();
            $option['model'] = $choice->model;
            $option['effort'] = $choice->effort;
            $option['mark'] = $driver->mark();
            $option['note'] = "{$models->labelOf($choice->model)} · {$models->effortLabelOf($choice->effort)}";
        }

        return NewAgentOptionData::from($option);
    }
}
