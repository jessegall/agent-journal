<?php

declare(strict_types=1);

namespace Domain\Artifacts\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalTool;
use Domain\Artifacts\Data\FoundComponentData;
use Domain\Artifacts\Data\SystemComponentListData;
use Domain\Artifacts\Data\SystemFoundData;
use Domain\Artifacts\Data\SystemPartData;
use Domain\Artifacts\Data\SystemPartsData;
use Domain\Artifacts\Dto\SystemInForce;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\DesignSystemsInForce;
use Domain\Artifacts\Support\SystemPartIndex;
use Domain\Artifacts\Support\SystemSearch;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use JsonException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Finds the components, rules and values of a design system an agent may read, or lists every component.
 */
#[WholeOutput]
#[Name('design_systems_search')]
#[Description('artifacts.mcp.tools.design_systems_search.description')]
final class SearchDesignSystemsTool extends JournalTool
{
    /**
     * How long the line of a component is in the list of all.
     */
    private const int LINE_WIDTH = 90;

    public function __construct(
        private readonly DesignSystemsInForce $systems,
        private readonly SystemPartIndex $index,
        private readonly SystemSearch $search,
        private readonly CurrentActor $current,
        private readonly WorkingFolderReader $folders,
        private readonly Gate $gate,
    ) {}

    /**
     * Gives what the words find, in the version the agent may read.
     *
     * @param  Request  $request
     * @return Response
     *
     * @throws JsonException when the answer cannot be written as JSON
     */
    public function handle(Request $request): Response
    {
        $named = $request->string('system')->toString();
        $project = $this->folders->projectKeyOf($this->current->actor());
        $systemId = $this->systemIdOf($named, $project);

        foreach ($systemId as $id) {
            try {
                return $this->answerFor($id, $request->string('words')->trim()->toString(), $project);
            } catch (DomainRefusal $refusal) {
                return Response::error($refusal->messageForAgent());
            }
        }

        return Response::text($this->noSystemPrompt());
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'words' => $schema->string()
                ->description(__('artifacts.mcp.tools.design_systems_search.words.description')),
            'system' => $schema->string()
                ->description(__('artifacts.mcp.tools.design_systems_search.system.description')),
        ];
    }

    /**
     * @param  string  $systemId
     * @param  string  $words
     * @param  Option<string>  $project
     * @return Response
     *
     * @throws JsonException
     */
    private function answerFor(string $systemId, string $words, Option $project = new None()): Response
    {
        $system = Artifact::query()->forType(ArtifactType::System)->whereKey($systemId)->first();

        if ($system === null) {
            return Response::error(__('core.policy.unavailable'));
        }

        foreach ($this->versionFor($system, $project) as $version) {
            $held = $this->index->of($system, $version);

            return self::textResponseOf([
                'designSystem' => [
                    'id' => $system->id,
                    'title' => $system->title,
                    'version' => $version,
                ],
                'from' => $this->fromOutsidePrompt(),
                ...$this->partsFor($words, $held)->toArray(),
            ]);
        }

        if ($this->systems->named($system->id)->isDefined()) {
            throw ArtifactRefused::systemClosed();
        }

        return Response::error(__('core.policy.unavailable'));
    }

    /**
     * The version the agent may read: the one opened to it, else the newest of one it may read anyway.
     *
     * @param  Artifact  $system
     * @param  Option<string>  $project
     * @return Option<int>
     */
    private function versionFor(Artifact $system, Option $project = new None()): Option
    {
        $actor = $this->current->actor();
        $opened = $this->systems->openedTo($actor, $system->id, $project);

        if ($opened->isDefined() || ! $this->gate->forUser($actor)->allows('view', $system)) {
            return $opened;
        }

        return new Some($system->version);
    }

    /**
     * Every component in its group, one line each.
     *
     * @param  list<SystemPartData>  $parts
     * @return SystemComponentListData
     */
    private function everyPart(array $parts): SystemComponentListData
    {
        $groups = [];

        foreach ($parts as $part) {
            $group = $part->group->getOrCall($this->noGroupLabel(...));

            $groups[$group][] = $this->listedLine($part);
        }

        ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);

        return new SystemComponentListData(count($parts), $groups);
    }

    /**
     * The name of the component, with what it is when it says so.
     *
     * @param  SystemPartData  $part
     * @return string
     */
    private function listedLine(SystemPartData $part): string
    {
        return $part->summary
            ->map(static fn (string $summary): string => "{$part->name}: ".Str::limit($summary, self::LINE_WIDTH))
            ->getOrElse($part->name);
    }

    /**
     * The best components, rules and values for the words, each list with how many more there are.
     *
     * @param  SystemPartsData  $held
     * @param  string  $words
     * @return SystemFoundData
     */
    private function found(SystemPartsData $held, string $words): SystemFoundData
    {
        $parts = $this->search->parts($held->parts, $words);
        $rules = $this->search->rules($held->rules, $words);
        $values = $this->search->values($held->values, $words);
        $limit = SystemSearch::RESULT_LIMIT;

        return new SystemFoundData(
            array_map($this->shownPart(...), array_slice($parts, 0, $limit)),
            max(0, count($parts) - $limit),
            array_slice($rules, 0, $limit),
            max(0, count($rules) - $limit),
            array_column(array_slice($values, 0, $limit), 1, 0),
            max(0, count($values) - $limit),
        );
    }

    /**
     * @param  SystemPartData  $part
     * @return FoundComponentData
     */
    private function shownPart(SystemPartData $part): FoundComponentData
    {
        return new FoundComponentData($part->name, $part->summary, $part->classes, $part->files);
    }

    /**
     * The group of components that name none.
     */
    private function noGroupLabel(): string
    {
        return __('artifacts.systems.no_group');
    }

    /**
     * The words that say no system was found.
     */
    private function noSystemPrompt(): string
    {
        return __('artifacts.prompts.system.none');
    }

    /**
     * The words that say what was found comes from outside the project.
     */
    private function fromOutsidePrompt(): string
    {
        return __('artifacts.prompts.system.found_from_outside');
    }

    /**
     * The system that was named, or that of the project.
     *
     * @param  string  $named
     * @param  Option<string>  $project
     * @return Option<string>
     */
    private function systemIdOf(string $named, Option $project = new None()): Option
    {
        return Option::fromValue($named)->orElse(
            $this->systems->forProject($project)->map(static fn (SystemInForce $found): string => $found->system->id),
        );
    }

    /**
     * The parts that match the words.
     *
     * @param  string  $words
     * @param  SystemPartsData  $held
     * @return SystemComponentListData|SystemFoundData
     */
    private function partsFor(string $words, SystemPartsData $held): SystemComponentListData|SystemFoundData
    {
        foreach (Option::fromValue($words) as $sought) {
            return $this->found($held, $sought);
        }

        return $this->everyPart($held->parts);
    }
}
