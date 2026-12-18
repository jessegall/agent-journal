<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Scripting\Contracts\ScriptComparison;
use App\Engine\Scripting\Contracts\ScriptPredicate;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptRegistry;
use Illuminate\Container\Container;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\PropertyForMorph;
use Spatie\LaravelData\Contracts\PropertyMorphableData;

/**
 * A condition a script tests: an operand, a comparison, a question about a value, or conditions joined together.
 */
abstract class ConditionNode extends JournalData implements PropertyMorphableData
{
    /**
     * The morphed by.
     */
    private const string MORPHED_BY = 'type';

    /**
     * The classes of the conditions the language itself has, by the word a stored condition names.
     *
     * @var array<string, class-string<ConditionNode>>
     */
    private const array LANGUAGE_CONDITIONS = [
        AndNode::WORD => AndNode::class,
        OrNode::WORD => OrNode::class,
        NotNode::WORD => NotNode::class,
        FieldNode::WORD => FieldNode::class,
        LiteralNode::WORD => LiteralNode::class,
        ListNode::WORD => ListNode::class,
        SumNode::WORD => SumNode::class,
        DifferenceNode::WORD => DifferenceNode::class,
    ];

    /**
     * The word a stored condition is read back by: a registered comparison or question, or a word of the language.
     */
    #[Computed, PropertyForMorph]
    public string $type {
        get => $this->word();
    }

    /**
     * The word the condition is stored under.
     */
    abstract public function word(): string;

    /**
     * Whether the condition holds for what the script reads.
     */
    abstract public function holds(ScriptRun $run): bool;

    /**
     * Hands the validator what the condition names.
     */
    abstract public function validateWith(ScriptValidation $validation): void;

    /**
     * The scope the condition requires the actor to be in, such as Journal.Actors.Scope.Agent; none when it
     * requires nothing about the actor's type, or nothing that holds for certain.
     *
     * @return Option<string>
     */
    public function testedActorScope(): Option
    {
        return None::create();
    }

    /**
     * The scope the condition requires the actor to be in when it requires nothing else, so failing it means the actor
     * is outside that scope; none otherwise.
     *
     * @return Option<string>
     */
    public function onlyTestedActorScope(): Option
    {
        return None::create();
    }

    /**
     * The registered words the condition needs.
     *
     * @return list<string>
     */
    public function uses(): array
    {
        return [];
    }

    /**
     * The class of the stored condition whose word its values name.
     *
     * @param  array<string, mixed>  $properties
     * @return class-string<ConditionNode>
     */
    #[Override]
    public static function morph(array $properties): string
    {
        $word = (string) $properties[self::MORPHED_BY];

        return self::LANGUAGE_CONDITIONS[$word] ?? self::registeredConditionClassOf($word);
    }

    /**
     * The registry of the words of scripts.
     */
    protected static function registry(): ScriptRegistry
    {
        return Container::getInstance()->make(ScriptRegistry::class);
    }

    /**
     * The class of a stored comparison or question of these registered words; a stand-in when no domain that is on
     * gives them.
     *
     * @param  string  $words
     * @return class-string<ConditionNode>
     */
    private static function registeredConditionClassOf(string $words): string
    {
        if (self::registry()->conditionOf($words, ScriptComparison::class)->isDefined()) {
            return ComparisonNode::class;
        }

        $predicate = self::registry()->conditionOf($words, ScriptPredicate::class);

        if ($predicate->isDefined()) {
            return PredicateNode::class;
        }

        return MissingConditionNode::class;
    }
}
