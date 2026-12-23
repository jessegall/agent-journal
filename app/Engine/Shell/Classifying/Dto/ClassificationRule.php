<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Classifying\ArgumentCursor;
use App\Engine\Shell\Classifying\ArgumentReading;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\Enums\ReadOnlyProof;
use App\Engine\Shell\Parsing\Dto\Argument;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * One rule of a program: the subcommands it covers, what they do, and the options and operands they accept.
 */
final class ClassificationRule extends JournalDto
{
    /**
     * The option bundle.
     */
    private const string OPTION_BUNDLE = '/^-[A-Za-z0-9]{2,}$/';

    /**
     * The numeric option.
     */
    private const string NUMERIC_OPTION = '/^-[0-9]+$/';

    /**
     * @param  list<string>  $subcommands
     * @param  list<Action>  $actions
     * @param  list<KnownOption>  $options
     * @param  OperandRule  $operands
     * @param  bool  $endsOptionsAtDoubleDash
     * @param  bool  $acceptsNumericOptions
     * @param  list<string>  $tools
     * @param  bool  $acceptsUnlistedOptions
     * @param  bool  $runsUnseenSource  whether the program runs a script or code the classifier does not read
     * @param  ReadOnlyProof  $onlyReads  how sure it is that the program leaves every file as it is
     */
    public function __construct(
        public readonly array $subcommands,
        public readonly array $actions,
        #[DataCollectionOf(KnownOption::class)]
        public readonly array $options,
        public readonly OperandRule $operands,
        public readonly bool $endsOptionsAtDoubleDash,
        public readonly bool $acceptsNumericOptions,
        public readonly array $tools = [],
        public readonly bool $acceptsUnlistedOptions = false,
        public readonly bool $runsUnseenSource = false,
        public readonly ReadOnlyProof $onlyReads = ReadOnlyProof::Unproven,
    ) {}

    /**
     * How many of the arguments are this rule's subcommands, or none when they do not start with them.
     *
     * @param  list<Argument>  $arguments
     * @return Option<int>
     */
    public function subcommandLength(array $arguments): Option
    {
        $cursor = new ArgumentCursor($arguments);

        foreach ($this->subcommands as $subcommand) {
            if (! $cursor->isAt($subcommand)) {
                return None::create();
            }

            $cursor->advance();
        }

        return new Some(count($this->subcommands));
    }

    /**
     * A reading of the arguments after the subcommands against this rule.
     *
     * @param  list<Argument>  $arguments
     * @return ArgumentReading
     */
    public function readingOf(array $arguments): ArgumentReading
    {
        $cursor = new ArgumentCursor($arguments);

        return new ArgumentReading($this, $cursor);
    }

    /**
     * The options an option argument stands for: one by name, a number, or a bundle of one letter options; none
     * when this rule does not accept it.
     *
     * @param  string  $text
     * @return list<KnownOption>
     */
    public function optionsIn(string $text): array
    {
        $named = array_find($this->options, $this->matchesText($text));

        if ($named !== null) {
            return [$named];
        }

        if ($this->isNumericOption($text)) {
            return [new KnownOption(names: [$text])];
        }

        return $this->bundleOptionsIn($text);
    }

    /**
     * Whether the text is a number written as an option, such as -5, and this rule accepts those.
     */
    private function isNumericOption(string $text): bool
    {
        return $this->acceptsNumericOptions && preg_match(self::NUMERIC_OPTION, $text) === 1;
    }

    /**
     * The options a bundle of letters such as -la stands for, or none when the text is no bundle.
     *
     * @param  string  $text
     * @return list<KnownOption>
     */
    private function bundleOptionsIn(string $text): array
    {
        $isBundle = preg_match(self::OPTION_BUNDLE, $text) === 1;

        if (! $isBundle) {
            return [];
        }

        return $this->bundleOptions(substr($text, 1));
    }

    /**
     * Whether an option this rule requires is not among those seen.
     *
     * @param  list<KnownOption>  $seen
     * @return bool
     */
    public function missesRequiredOption(array $seen): bool
    {
        foreach ($this->options as $option) {
            $isMissing = $option->isRequired && ! in_array($option, $seen, true);

            if ($isMissing) {
                return true;
            }
        }

        return false;
    }

    /**
     * The options a bundle of letters stands for: a valued first letter with its value attached, or one flag per
     * letter with a valued one only last; none when a letter is not accepted.
     *
     * @param  string  $letters
     * @return list<KnownOption>
     */
    private function bundleOptions(string $letters): array
    {
        $valuedFirst = $this->optionWithLetter($letters[0])->filter(self::takesValue(...));

        if ($valuedFirst->isDefined()) {
            return [$valuedFirst->get()];
        }

        $options = [];
        $last = strlen($letters) - 1;

        foreach (str_split($letters) as $position => $letter) {
            $option = $this->optionWithLetter($letter);
            $isRefused = $option->isEmpty() || ($option->get()->takesValue && $position < $last);

            if ($isRefused) {
                return [];
            }

            $options[] = $option->get();
        }

        return $options;
    }

    /**
     * The option of this rule with this one letter name, or none.
     *
     * @param  string  $letter
     * @return Option<KnownOption>
     */
    private function optionWithLetter(string $letter): Option
    {
        return Option::fromValue(array_find($this->options, $this->hasLetter($letter)));
    }

    /**
     * Gives whether an option matches the text.
     *
     * @param  string  $text
     * @return callable(KnownOption): bool
     */
    private function matchesText(string $text): callable
    {
        return fn (KnownOption $option) => $option->matches($text);
    }

    /**
     * Gives whether an option has the one letter name.
     *
     * @param  string  $letter
     * @return callable(KnownOption): bool
     */
    private function hasLetter(string $letter): callable
    {
        return fn (KnownOption $option) => $option->hasLetter($letter);
    }

    /**
     * Whether the option takes a value.
     */
    private static function takesValue(KnownOption $option): bool
    {
        return $option->takesValue;
    }
}
