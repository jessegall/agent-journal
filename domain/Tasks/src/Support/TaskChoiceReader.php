<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\CreationOptionData;
use App\Http\Dto\RecordReceiver;
use App\Http\Support\RecordReceiverReader;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Domain\Projects\ProjectNames;
use Domain\Tasks\Dto\HolderChoices;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * Who a user can give a task to and the projects it can be for, as the options of a form.
 */
#[Scoped]
final readonly class TaskChoiceReader
{
    /**
     * The most projects a form offers, the newest ones.
     */
    private const int PROJECT_MAXIMUM = 500;

    /**
     * The most agents a searched choice offers at once.
     */
    private const int HOLDERS_AT_ONCE = 20;

    public function __construct(
        private CurrentActor $current,
        private RecordReceiverReader $receivers,
        private ProjectsApi $projects,
    ) {}

    /**
     * The user, anyone, and each agent of the user no other agent started, with its chat beside its name; for an owner of
     * the journal those of every user.
     *
     * @return list<CreationOptionData>
     */
    public function holders(): array
    {
        return [...$this->people(), ...array_map(self::optionOf(...), $this->receivers->all())];
    }

    /**
     * The user, anyone and the newest agents that match the words, with the chosen one when it is not among them.
     *
     * @param  Option<string>  $words
     * @param  Option<string>  $chosen
     * @return HolderChoices
     */
    public function firstHolders(Option $words = new None(), Option $chosen = new None()): HolderChoices
    {
        $found = $this->receivers->newest(self::HOLDERS_AT_ONCE + 1, $words);
        $shown = array_slice($found, 0, self::HOLDERS_AT_ONCE);
        $options = [...$this->peopleNamed($words), ...array_map(self::optionOf(...), $shown)];
        $offered = array_column($options, 'value');
        $missing = $chosen->filterNot(static fn (string $id): bool => in_array($id, $offered, true));

        foreach ($missing as $actorId) {
            array_push($options, ...array_map(self::optionOf(...), $this->receivers->among([$actorId])));
        }

        return new HolderChoices($options, $words->isDefined() || count($found) > self::HOLDERS_AT_ONCE);
    }

    /**
     * The user and anyone, as options.
     *
     * @return list<CreationOptionData>
     */
    private function people(): array
    {
        return [
            CreationOptionData::of($this->viewerId(), __('tasks.holder.me')),
            CreationOptionData::of(TaskReceivers::ANYONE, __('tasks.holder.anyone')),
        ];
    }

    /**
     * The user and anyone whose word holds the words.
     *
     * @param  Option<string>  $words
     * @return list<CreationOptionData>
     */
    private function peopleNamed(Option $words = new None()): array
    {
        $people = $this->people();

        foreach ($words as $searched) {
            return array_values(array_filter(
                $people,
                static fn (CreationOptionData $person): bool => Str::contains($person->label, $searched, true),
            ));
        }

        return $people;
    }

    /**
     * The agent as an option, with its chat beside its name.
     */
    private static function optionOf(RecordReceiver $agent): CreationOptionData
    {
        return CreationOptionData::of($agent->actorId, implode(' · ', [$agent->name, ...$agent->chat]));
    }

    /**
     * No project, and each project.
     *
     * @return list<CreationOptionData>
     */
    public function projects(): array
    {
        $options = [CreationOptionData::of(ProjectRecords::NO_PROJECT, __('tasks.project.none'))];
        $filters = ProjectFilters::all()->limit(self::PROJECT_MAXIMUM);

        foreach ($this->projects->findMany($filters, new ProjectNames()) as $project) {
            $options[] = CreationOptionData::of($project->id, $project->name);
        }

        return $options;
    }

    /**
     * The id of the user who looks.
     */
    public function viewerId(): string
    {
        return $this->current->actor()->actorId();
    }
}
