<?php

declare(strict_types=1);

namespace Domain\Delegation\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Contracts\DispatchQuestions;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Dto\PlannedDispatch;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfileFilters;

/**
 * Asks the parts of the journal what they want confirmed about dispatches before any child agent starts.
 */
final class DispatchQuestionService
{
    /**
     * Each profile read, by its id, so jobs on one profile and both sides of a call read it once.
     *
     * @var array<string, Option<ProfileContract>>
     */
    private array $read = [];

    public function __construct(
        private readonly Journal $journal,
        private readonly ProfilesApi $profiles,
        private readonly AccountProviderRegistry $providers,
    ) {}

    /**
     * The question of the first part that has one.
     *
     * @param  list<DispatchAgentCommand>  $commands
     * @return Option<string>
     */
    public function questionFor(array $commands): Option
    {
        if ($commands === []) {
            return new None();
        }

        $plans = $this->plansOf($commands);

        foreach ($this->parts() as $part) {
            $question = $part->questionFor($plans);

            if ($question->isDefined()) {
                return $question;
            }
        }

        return new None();
    }

    /**
     * The line of the first part that has one, once the dispatches went through.
     *
     * @param  list<DispatchAgentCommand>  $commands
     * @return Option<string>
     */
    public function remarkFor(array $commands): Option
    {
        $plans = $this->plansOf($commands);

        foreach ($this->parts() as $part) {
            $remark = $part->remarkFor($plans);

            if ($remark->isDefined()) {
                return $remark;
            }
        }

        return new None();
    }

    /**
     * Has each part keep the parent's answer.
     *
     * @param  list<DispatchAgentCommand>  $commands
     * @param  string  $answer
     */
    public function keepAnswer(array $commands, string $answer): void
    {
        $plans = $this->plansOf($commands);

        foreach ($this->parts() as $part) {
            $part->keepAnswer($plans, $answer);
        }
    }

    /**
     * The parts that ask about a dispatch.
     *
     * @return list<DispatchQuestions>
     */
    private function parts(): array
    {
        return $this->journal->extensions()->implementing(DispatchQuestions::class)->make();
    }

    /**
     * Each dispatch with the model it would run; one on a profile that is gone, or with a model no provider runs, is left
     * to the dispatch to refuse.
     *
     * @param  list<DispatchAgentCommand>  $commands
     * @return list<PlannedDispatch>
     */
    private function plansOf(array $commands): array
    {
        $plans = [];

        foreach ($commands as $command) {
            foreach ($this->profileOf($command->profileId) as $profile) {
                foreach ($this->modelOf($command->data, $profile) as $model) {
                    $isChosenModel = $model->key() !== $profile->driver->models()->currentNameOf($profile->model);

                    $plans[] = new PlannedDispatch($command->data, $model, $isChosenModel);
                }
            }
        }

        return $plans;
    }

    /**
     * The model the dispatch chose, or else that of the profile.
     *
     * @param  DispatchAgentData  $data
     * @param  ProfileContract  $profile
     * @return Option<DriverModel>
     */
    private function modelOf(DispatchAgentData $data, ProfileContract $profile): Option
    {
        $chosenKey = $data->providerChoice()->getOrElse($profile->driver->key());
        $isOfProfile = $chosenKey === $profile->driver->key();

        foreach ($this->providersFor($data, $profile) as $provider) {
            $fallback = $isOfProfile ? $profile->model : $provider->models()->keys()[0];
            $model = $provider->models()->find($data->modelChoice()->getOrElse($fallback));

            if ($model->isDefined()) {
                return $model;
            }
        }

        return new None();
    }

    /**
     * The providers the dispatch may run on, that of the profile first.
     *
     * @param  DispatchAgentData  $data
     * @param  ProfileContract  $profile
     * @return list<AccountProvider>
     */
    private function providersFor(DispatchAgentData $data, ProfileContract $profile): array
    {
        $all = $this->providers->all();

        foreach ($data->providerChoice() as $key) {
            return array_values(array_filter(
                $all,
                static fn (AccountProvider $provider): bool => $provider->key() === $key,
            ));
        }

        if ($data->modelChoice()->isEmpty()) {
            return [$profile->driver];
        }

        return [$profile->driver, ...$all];
    }

    /**
     * The profile with the id; none for one that is gone.
     *
     * @param  string  $profileId
     * @return Option<ProfileContract>
     */
    private function profileOf(string $profileId): Option
    {
        $filters = ProfileFilters::all()->only($profileId);

        return $this->read[$profileId] ??= $this->profiles->findFirst($filters);
    }
}
