<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\JournalTool;
use App\Enums\Icon;
use App\Http\Pages\Contracts\ActionMark;
use App\Http\Pages\Contracts\ActionMarkProvider;
use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkMoment;
use App\Http\Pages\Exceptions\ActionMarkConflict;
use App\Mcp\ToolIndex;
use App\Mcp\Tools\StartProcessTool;
use PhpOption\Option;

/**
 * The one action of every tool of the journal: the action its domain names for it, else its domain's default.
 */
final class ActionMarkRegistry
{
    /**
     * The action of each tool class.
     *
     * @var array<string, ActionDefinition>
     */
    private array $actions = [];

    public function __construct(private ToolIndex $index, DomainRegistry $domains)
    {
        $named = [];
        $defaults = [ToolIndex::ENGINE => self::engineDefault()];

        foreach ([
            ...self::processAction(),
            ...self::providedBy($domains),
        ] as $owner => $definitions) {
            foreach ($definitions as $definition) {
                $named = $definition->claimedIn($named);
                $defaults = self::withDefault($defaults, $owner, $definition);
            }
        }

        foreach ($index->classes() as $class) {
            $owner = $index->ownerOf($class);

            $action = $named[$class] ?? $defaults[$owner] ?? null;

            $this->actions[$class] = $action ?? throw ActionMarkConflict::noAction($class, $owner);
        }
    }

    /**
     * The action of the tool an agent called by the name, as a hook names it; none for a tool the journal does not know.
     *
     * @param  string  $toolName
     * @return Option<ActionDefinition>
     */
    public function actionOf(string $toolName): Option
    {
        $isJournalTool = JournalTool::isNamed($toolName);

        return $this->actionNamed(JournalTool::nameOf($toolName))->filter(static fn (): bool => $isJournalTool);
    }

    /**
     * The action of the tool an agent calls by the name, such as tasks_create; none for a name the journal does not know.
     *
     * @param  string  $name
     * @return Option<ActionDefinition>
     */
    public function actionNamed(string $name): Option
    {
        return $this->index->classNamed($name)->map(fn (string $class): ActionDefinition => $this->actions[$class]);
    }

    /**
     * The action of every tool class, for a check that each has exactly one.
     *
     * @return array<string, ActionDefinition>
     */
    public function actions(): array
    {
        return $this->actions;
    }

    /**
     * The defaults so far with the owner's default added when the definition is one; a second default is refused.
     *
     * @param  array<string, ActionDefinition>  $defaults
     * @param  string  $owner
     * @param  ActionDefinition  $definition
     * @return array<string, ActionDefinition>
     */
    private static function withDefault(array $defaults, string $owner, ActionDefinition $definition): array
    {
        if (! $definition->isDefault) {
            return $defaults;
        }

        $prior = $defaults[$owner] ?? null;

        if ($prior !== null) {
            throw ActionMarkConflict::twoActions($owner, $prior->key(), $definition->key());
        }

        return [
            ...$defaults,
            $owner => $definition,
        ];
    }

    /**
     * The actions each domain that declares them gives, by the domain's class.
     *
     * @param  DomainRegistry  $domains
     * @return array<string, list<ActionDefinition>>
     */
    private static function providedBy(DomainRegistry $domains): array
    {
        $provided = [];

        foreach ($domains->providing(ActionMarkProvider::class) as $domain) {
            $definitions = array_map(self::definitionOf(...), $domain->actionMarks());

            $provided[$domain::class] = array_values(array_filter($definitions));
        }

        return $provided;
    }

    /**
     * The engine's own action that starts a process, whose line is the process card.
     *
     * @return array<string, list<ActionDefinition>>
     */
    private static function processAction(): array
    {
        $preview = new MarkPreview(__('core.action_marks.process'), Icon::Terminal);

        return [
            ToolIndex::ENGINE => [
                new ActionDefinition('process', MarkMoment::Process, $preview, [StartProcessTool::class]),
            ],
        ];
    }

    /**
     * The engine's default action for its own tools.
     */
    private static function engineDefault(): ActionDefinition
    {
        $preview = new MarkPreview(__('core.action_marks.journal'), Icon::Journal);

        return new ActionDefinition('journal', MarkMoment::Request, $preview, isDefault: true);
    }

    /**
     * The action as the definition the registry reads; null for an action of another kind, which is left out.
     */
    private static function definitionOf(ActionMark $action): ActionDefinition|null
    {
        if ($action instanceof ActionDefinition) {
            return $action;
        }

        return null;
    }
}
