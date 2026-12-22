<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The kinds of statements of a component's script, in the order they stand in. The kinds that set the component up share one section.
 */
enum ScriptSection: string
{
    use ComparesSelf;
    case Types = 'Types';
    case Props = 'Props';
    case Options = 'Options';
    case Emits = 'Emits';
    case Models = 'Models';
    case Constants = 'Constants';
    case State = 'State';
    case Composables = 'Composables';
    case Computed = 'Computed';
    case Watchers = 'Watchers';
    case Lifecycle = 'Lifecycle';
    case Methods = 'Methods';
    case Exports = 'Exports';

    /**
     * How the statements of a section start, checked from the first to the last.
     */
    private const array STARTS = [
        '/^(?:export )?(?:type|interface) /' => self::Types,
        '/^(?:const \w+ = )?(?:withDefaults\(\s*)?defineProps\b/' => self::Props,
        '/^(?:const .+? = )?defineModel\b/s' => self::Models,
        '/^(?:const \w+ = )?defineEmits\b/' => self::Emits,
        '/^(?:const \w+ = )?define(?:Options|Slots)\b/' => self::Options,
        '/^defineExpose\b/' => self::Exports,
        '/^(?:async )?function\b/' => self::Methods,
        '/^const \w+(?:: [^=]+)? = (?:async )?(?:\((?:[^()]|\([^()]*\))*\)|\w+)(?:: [^=]+)? =>/' => self::Methods,
        '/^let |^const \w+(?:: .+?)? = (?:ref|shallowRef|reactive|useForm|useTemplateRef|new \w+)\b/s' => self::State,
        '/^const \w+(?:: .+?)? = computed\b/s' => self::Computed,
        '/^const (?:\w+(?:: .+?)?|[\[{].*?[\]}]) = (?:use[A-Z]|inject\b)|^const [\[{]/s' => self::Composables,
        '/^const /' => self::Constants,
        '/^(?:const \w+ = )?watch/' => self::Watchers,
    ];

    /**
     * What sets a component up: what it is given, what it emits and the constants it uses.
     */
    private const array SET_UP = [self::Props, self::Options, self::Emits, self::Models, self::Constants];

    /**
     * The section a statement belongs in; one that only runs something belongs to the life of the component.
     */
    public static function of(string $statement): self
    {
        return array_find(self::STARTS, static fn (self $section, string $start): bool => preg_match($start, $statement) === 1)
            ?? self::Lifecycle;
    }

    /**
     * The title of the section the kind stands in.
     */
    public function title(): string
    {
        if (in_array($this, self::SET_UP, true)) {
            return 'Setup';
        }

        return $this->value;
    }

    /**
     * The titles of the sections in their order.
     *
     * @return list<string>
     */
    public static function titles(): array
    {
        return array_values(
            array_unique(array_map(static fn (self $section): string => $section->title(), self::cases())),
        );
    }

    /**
     * @return string
     */
    public function divider(): string
    {
        return "// ----------[ {$this->title()} ]----------";
    }

    /**
     * @return int
     */
    public function position(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    /**
     * Whether the statements of the section run when the component is made, so all they use has to stand above them.
     */
    public function runsAtOnce(): bool
    {
        return in_array($this, [self::Constants, self::Models, self::State, self::Composables], true);
    }

    /**
     * The statements of the section in their order: the forms of the state come after all other state.
     *
     * @param  list<ScriptStatement>  $statements
     * @return list<ScriptStatement>
     */
    public static function ordered(array $statements): array
    {
        return [
            ...array_values(
                array_filter($statements, static fn (ScriptStatement $statement): bool => ! $statement->isForm()),
            ),
            ...array_values(
                array_filter($statements, static fn (ScriptStatement $statement): bool => $statement->isForm()),
            ),
        ];
    }

    /**
     * Whether the section holds what the component declares to others, each on a line of its own.
     */
    public function isDeclaration(): bool
    {
        return in_array($this, [self::Options, self::Props, self::Emits, self::Exports], true);
    }
}
