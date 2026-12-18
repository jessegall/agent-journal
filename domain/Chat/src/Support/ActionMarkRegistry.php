<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\DomainRegistry;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Pages\ActionDefinition;
use App\Http\Pages\Contracts\ActionMark;
use App\Http\Pages\Contracts\ActionMarkProvider;
use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Mcp\Contracts\ToolIndex;
use App\Mcp\Tools\StartProcessTool;
use Domain\Chat\Exceptions\ActionMarkConflict;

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

    /**
     * Every action by its key.
     *
     * @var array<string, ActionDefinition>
     */
    private array $definitions = [];

    /**
     * The class of the domain that declares each action, by the action's key.
     *
     * @var array<string, string>
     */
    private array $owners = [];

    public function __construct(private ToolIndex $index, DomainRegistry $domains)
    {
        $named = [];
        $defaults = [ToolIndex::ENGINE => self::engineDefault()];

        foreach ([
            ...self::processAction(),
            ...self::providedBy($domains),
        ] as $owner => $definitions) {
            foreach ($definitions as $definition) {
                $named = self::claimedIn($named, $definition->claims());
                $defaults = self::withDefault($defaults, $owner, $definition);

                $this->keep($owner, $definition);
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
     * The action of the tool an agent calls by the name, such as search; none for a name the journal does not know.
     *
     * @param  string  $name
     * @return Option<ActionDefinition>
     */
    public function actionNamed(string $name): Option
    {
        return $this->index->classNamed($name)->map(fn (string $class): ActionDefinition => $this->actions[$class]);
    }

    /**
     * The action with the key, such as memory.saved; none for a key no enabled domain declares.
     *
     * @param  string  $key
     * @return Option<ActionDefinition>
     */
    public function definitionWithKey(string $key): Option
    {
        return Option::fromArraysValue($this->definitions, $key);
    }

    /**
     * The class of the domain that declares the action with the key; none for a key no enabled domain declares.
     *
     * @param  string  $key
     * @return Option<string>
     */
    public function ownerOfKey(string $key): Option
    {
        return Option::fromArraysValue($this->owners, $key);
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
     * Keeps the action under its key with the domain that declares it; a key two actions share is refused.
     */
    private function keep(string $owner, ActionDefinition $definition): void
    {
        $key = $definition->key();
        $previous = $this->owners[$key] ?? null;

        if ($previous !== null) {
            throw ActionMarkConflict::sameKey($key, $previous, $owner);
        }

        $this->definitions[$key] = $definition;

        $this->owners[$key] = $owner;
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

        $previous = $defaults[$owner] ?? null;

        if ($previous !== null) {
            throw ActionMarkConflict::twoActions($owner, $previous->key(), $definition->key());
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
        $line = new MarkPreview(__('chat.action_marks.process'), Icon::Terminal);

        return [
            ToolIndex::ENGINE => [
                new ActionDefinition('process', MarkStep::Process, $line, [StartProcessTool::class]),
            ],
        ];
    }

    /**
     * The engine's default action for its own tools.
     */
    private static function engineDefault(): ActionDefinition
    {
        $line = new MarkPreview(__('chat.action_marks.journal'), Icon::Journal);

        return new ActionDefinition('journal', MarkStep::Request, $line, isDefault: true);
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

    /**
     * The tools already claimed with the new claims added; refused for a tool claimed twice.
     *
     * @param  array<class-string, ActionDefinition>  $named
     * @param  array<class-string, ActionDefinition>  $claims
     * @return array<class-string, ActionDefinition>
     */
    private static function claimedIn(array $named, array $claims): array
    {
        foreach (array_intersect_key($claims, $named) as $tool => $claim) {
            throw ActionMarkConflict::twoActions($tool, $named[$tool]->key(), $claim->key());
        }

        return [
            ...$named,
            ...$claims,
        ];
    }
}
