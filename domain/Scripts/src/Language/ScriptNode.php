<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Closure;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Illuminate\Container\Container;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\PropertyForMorph;
use Spatie\LaravelData\Contracts\PropertyMorphableData;

/**
 * One statement of a parsed script, with the line it came from: what is checked, and what runs.
 */
abstract class ScriptNode extends JournalData implements PropertyMorphableData
{
    /**
     * The morphed by.
     */
    private const string MORPHED_BY = 'type';

    /**
     * The line of the script the statement begins on.
     */
    #[Computed]
    abstract public int $line { get; }

    /**
     * The words the statement is registered under, such as IF, which a stored statement is read back by.
     */
    #[Computed, PropertyForMorph]
    public string $type {
        get => $this->keyword();
    }

    /**
     * The word the statement begins with, such as IF.
     */
    abstract public function keyword(): string;

    /**
     * What follows the word, as the flow shows it; none for a statement that shows only its word.
     *
     * @return Option<string>
     */
    abstract public function summary(): Option;

    /**
     * Runs the statement and gives what it says to the actor or sends to the bus.
     *
     * @param  ScriptRun  $run
     * @return iterable<mixed>
     */
    abstract public function run(ScriptRun $run): iterable;

    /**
     * Hands the validation what the statement names, before the script is saved.
     */
    abstract public function validateWith(ScriptValidation $validation): void;

    /**
     * The registered words the statement needs, its own among them.
     *
     * @return list<string>
     */
    public function uses(): array
    {
        return [$this->type];
    }

    /**
     * The statement with every name it runs written in full, such as the command of a DISPATCH, so it runs without the
     * USE lines of its script; a statement that names nothing is itself.
     *
     * @param  Closure(string): string  $expandName
     * @return ScriptNode
     */
    public function withFullNames(Closure $expandName): self
    {
        return $this;
    }

    /**
     * The class of the stored statement whose registered words its values name; a stand-in when no domain that is on
     * registers them now.
     *
     * @param  array<string, mixed>  $properties
     * @return class-string<ScriptNode>
     */
    #[Override]
    public static function morph(array $properties): string
    {
        $registry = Container::getInstance()->make(ScriptRegistry::class);
        $words = (string) $properties[self::MORPHED_BY];

        $nodeClass = $registry->keywordOf($words)
            ->map(static fn (ScriptKeyword $keyword): string => Keyword::of($keyword)->node);

        return $nodeClass->getOrElse(MissingStatementNode::class);
    }
}
