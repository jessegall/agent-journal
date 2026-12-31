<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Exceptions\HookProgramAway;
use App\Engine\Shell\Lines\Dto\Argument;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use App\Engine\Shell\Lines\Enums\LineOutcome;
use App\Engine\States\Data\RefusedCommandData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * Says which refused commands a shell line runs, also of a line that is not read whole and names a ruled program.
 */
#[Scoped]
final readonly class RefusedLineMatcher
{
    /**
     * The shells whose line after -c is read as well.
     */
    private const array SHELLS = ['sh', 'bash', 'dash', 'zsh'];

    /**
     * How deep a shell inside a shell is still read.
     */
    private const int SHELLS_DEPTH = 3;

    /**
     * The options of a push that send more than the branches it names.
     */
    private const array EVERY_BRANCH = ['--all', '--mirror', '--branches'];

    public function __construct(private ShellLineReader $lines) {}

    /**
     * The rules the line is refused by, and one that asks to write it out when a part of it cannot be read.
     *
     * @param  string  $line
     * @param  list<RefusedCommandData>  $rules
     * @return list<RefusedCommandData>
     */
    public function refusalsOf(string $line, array $rules): array
    {
        [$commands, $unread] = $this->read($line, 0);

        $refused = array_values(array_filter(
            $rules,
            fn (RefusedCommandData $rule): bool => array_any(
                $commands,
                fn (array $command): bool => $this->matches($rule, ...$command),
            ),
        ));

        $named = array_filter($rules, fn (RefusedCommandData $rule): bool => array_any(
            $unread,
            fn (string $text): bool => $this->names($text, $rule->program),
        ));

        foreach (array_slice($named, 0, 1) as $rule) {
            $refused[] = new RefusedCommandData($rule->program, [], __('core.shell.write_command_out'));
        }

        return $refused;
    }

    /**
     * Each command of the line as its program and words, and the texts that could not be read whole.
     *
     * @param  string  $source
     * @param  int  $depth
     * @return array{list<array{string, list<Option<string>>}>, list<string>}
     */
    private function read(string $source, int $depth): array
    {
        try {
            $line = $this->lines->read($source);
        } catch (HookProgramAway) {
            return [[], [$source]];
        }

        $commands = [];
        $unread = $line->outcome->is(LineOutcome::Complete) ? [] : [$source];

        foreach ($line->segments as $segment) {
            $words = $this->wordsOf($segment);
            $program = $words[0] ?? new None();

            if ($program->isEmpty()) {
                if ($segment->program->isDefined()) {
                    $unread[] = $source;
                }

                continue;
            }

            $name = basename($program->get());
            $arguments = array_slice($words, 1);

            $commands[] = [$name, $arguments];

            $inner = $this->innerLine($name, $arguments);

            if ($inner === []) {
                continue;
            }

            if ($inner[0]->isEmpty() || $depth >= self::SHELLS_DEPTH) {
                $unread[] = $source;

                continue;
            }

            [$innerCommands, $innerUnread] = $this->read($inner[0]->get(), $depth + 1);
            $commands = [...$commands, ...$innerCommands];
            $unread = [...$unread, ...$innerUnread];
        }

        return [$commands, $unread];
    }

    /**
     * The words of the command behind its wrappers, its program first; none for a word only known as the line runs.
     *
     * @param  CommandSegment  $segment
     * @return list<Option<string>>
     */
    private function wordsOf(CommandSegment $segment): array
    {
        return array_map(static fn (Argument $word): Option => $word->literal(), $segment->wordsBehindWrappers());
    }

    /**
     * The line the command hands to a shell: empty when it hands none, and none in it when that is not written out.
     *
     * @param  string  $program
     * @param  list<Option<string>>  $words
     * @return list<Option<string>>
     */
    private function innerLine(string $program, array $words): array
    {
        if ($program === 'eval') {
            return [self::joined($words)];
        }

        if (! in_array($program, self::SHELLS, true)) {
            return [];
        }

        foreach ($words as $place => $word) {
            if ($word->filter(static fn (string $text): bool => self::isLineOption($text))->isDefined()) {
                return [$words[$place + 1] ?? new None()];
            }
        }

        return [];
    }

    /**
     * The words as one line; none when one of them is not written out.
     *
     * @param  list<Option<string>>  $words
     * @return Option<string>
     */
    private static function joined(array $words): Option
    {
        $texts = [];

        foreach ($words as $word) {
            if ($word->isEmpty()) {
                return new None();
            }

            $texts[] = $word->get();
        }

        return new Some(implode(' ', $texts));
    }

    /**
     * Whether the option hands a shell its line, such as -c or -lc.
     */
    private static function isLineOption(string $word): bool
    {
        return preg_match('/^-[a-zA-Z]*c[a-zA-Z]*$/', $word) === 1;
    }

    /**
     * Whether a word of the text is the program, with or without its folder, in any capitals.
     */
    private function names(string $text, string $program): bool
    {
        $words = preg_split('~[^\p{L}\p{N}_\-./]+~u', $text) ?: [$text];

        return array_any($words, static fn (string $word): bool => strcasecmp(basename($word), $program) === 0);
    }

    /**
     * Whether the rule refuses the command.
     *
     * @param  RefusedCommandData  $rule
     * @param  string  $program
     * @param  list<Option<string>>  $words
     * @return bool
     */
    private function matches(RefusedCommandData $rule, string $program, array $words): bool
    {
        // A Mac runs a program in any capitals.
        if (strcasecmp($rule->program, $program) !== 0 || ! $this->hasOption($rule, $words)) {
            return false;
        }

        if ($this->hasExemptingOption($rule, $words)) {
            return false;
        }

        $isPush = $rule->program === 'git' && count($rule->words) === 3 && $rule->words[0] === 'push';

        if ($isPush) {
            return $this->pushes($rule->words[2], $words);
        }

        foreach ($this->endOf($rule->words, $words) as $end) {
            return $this->hasOperand($rule, array_slice($words, $end));
        }

        return false;
    }

    /**
     * Whether an option the rule lets through stands after the last writing of its first word and before --: alone, or with its value joined
     * to it, as -cname and --create=name.
     *
     * @param  RefusedCommandData  $rule
     * @param  list<Option<string>>  $words
     * @return bool
     */
    private function hasExemptingOption(RefusedCommandData $rule, array $words): bool
    {
        foreach (array_slice($words, $this->startOf($rule->words[0] ?? '*', $words)) as $word) {
            foreach ($word as $text) {
                if ($text === '--') {
                    return false;
                }

                if (array_any($rule->unlessOptions, self::isWritingOf(?, $text))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Where the word is written last: the start for any word, and past the end for one that is not written.
     *
     * @param  string  $first
     * @param  list<Option<string>>  $words
     * @return int
     */
    private function startOf(string $first, array $words): int
    {
        if ($first === '*') {
            return 0;
        }

        $start = count($words);

        foreach ($words as $place => $word) {
            foreach ($word as $text) {
                if ($text === $first) {
                    $start = $place;
                }
            }
        }

        return $start;
    }

    /**
     * Whether the word writes the option, alone or with its value joined to it.
     */
    private static function isWritingOf(string $option, string $word): bool
    {
        if (str_starts_with($option, '--')) {
            return $word === $option || str_starts_with($word, "{$option}=");
        }

        return str_starts_with($word, $option);
    }

    /**
     * Where the words of the rule end among those of the command, past options and their values; none when they are not
     * its first words.
     *
     * @param  list<string>  $expected
     * @param  list<Option<string>>  $words
     * @return list<int>
     */
    private function endOf(array $expected, array $words): array
    {
        $places = [0 => true];

        foreach ($expected as $word) {
            $next = [];
            $seen = [];
            $open = array_keys($places);

            while ($open !== []) {
                $place = array_pop($open);

                if (isset($seen[$place]) || $place >= count($words)) {
                    continue;
                }

                $seen[$place] = true;

                foreach ($words[$place] as $given) {
                    if (str_starts_with($given, '-')) {
                        $open[] = $place + 1;

                        if (! str_contains($given, '=')) {
                            $open[] = $place + 2;
                        }
                    } elseif ($word === '*' || $word === $given) {
                        $next[$place + 1] = true;
                    }
                }
            }

            $places = $next;
        }

        if ($places === []) {
            return [];
        }

        return [min(array_keys($places))];
    }

    /**
     * Whether a push may write the branch: it names it, or does not say which branches it sends.
     *
     * @param  string  $branch
     * @param  list<Option<string>>  $words
     * @return bool
     */
    private function pushes(string $branch, array $words): bool
    {
        foreach ($this->endOf(['push'], $words) as $end) {
            $rest = array_slice($words, $end);

            if (array_any($rest, self::sendsEveryBranch(...))) {
                return true;
            }

            $operands = array_values(array_filter($rest, self::isOperand(...)));

            if (count($operands) < 2) {
                return true;
            }

            return array_any(array_slice($operands, 1), fn (Option $spec): bool => $this->mayWrite($branch, $spec));
        }

        return false;
    }

    /**
     * Whether the word is an option that sends more than the named branches.
     *
     * @param  Option<string>  $word
     * @return bool
     */
    private static function sendsEveryBranch(Option $word = new None()): bool
    {
        return $word->filter(static fn (string $text): bool => in_array($text, self::EVERY_BRANCH, true))->isDefined();
    }

    /**
     * Whether the word is no option; one not written out counts.
     *
     * @param  Option<string>  $word
     * @return bool
     */
    private static function isOperand(Option $word = new None()): bool
    {
        return $word->filter(static fn (string $text): bool => str_starts_with($text, '-'))->isEmpty();
    }

    /**
     * Whether the written destination of a push may be the branch; one not written out counts.
     *
     * @param  string  $branch
     * @param  Option<string>  $spec
     * @return bool
     */
    private function mayWrite(string $branch, Option $spec = new None()): bool
    {
        foreach ($spec as $written) {
            $destination = Str::remove('refs/heads/', ltrim(Str::afterLast($written, ':'), '+'));

            return $branch === '*' || Str::length($destination) === 0
                || in_array($destination, [$branch, 'HEAD', '@'], true) || str_contains($destination, '*');
        }

        return true;
    }

    /**
     * Whether the command has the option the rule asks for, with its value; a value not written out counts.
     *
     * @param  RefusedCommandData  $rule
     * @param  list<Option<string>>  $words
     * @return bool
     */
    private function hasOption(RefusedCommandData $rule, array $words): bool
    {
        if ($rule->option->isEmpty()) {
            return true;
        }

        foreach ($words as $place => $word) {
            foreach ($word as $text) {
                if ($text === '--') {
                    return false;
                }

                if (! str_starts_with($text, '-')) {
                    continue;
                }

                [$name, $value] = $this->optionOf($rule->program, $text);

                if ($name !== $rule->option->get()) {
                    continue;
                }

                $given = $value->orElse($words[$place + 1] ?? new None());

                if ($rule->optionValue->isEmpty() || $given->isEmpty() || $given->get() === $rule->optionValue->get()) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The name of the option with the value written to it, the short ones of gh as their long names.
     *
     * @param  string  $program
     * @param  string  $word
     * @return array{string, Option<string>}
     */
    private function optionOf(string $program, string $word): array
    {
        $parts = explode('=', $word, 2);
        $name = $parts[0];
        $value = Option::fromArraysValue($parts, 1);

        if ($program !== 'gh') {
            return [$name, $value];
        }

        if (str_starts_with($name, '-X') && $name !== '-X') {
            return ['--method', new Some(substr($name, 2))];
        }

        $long = [
            '-X' => '--method',
            '-f' => '--raw-field',
            '-F' => '--field',
        ];

        return [$long[$name] ?? $name, $value];
    }

    /**
     * Whether the next operand holds the piece the rule asks for; one not written out counts.
     *
     * @param  RefusedCommandData  $rule
     * @param  list<Option<string>>  $rest
     * @return bool
     */
    private function hasOperand(RefusedCommandData $rule, array $rest): bool
    {
        if ($rule->operandContains->isEmpty()) {
            return true;
        }

        foreach ($rest as $word) {
            if ($word->isEmpty()) {
                return true;
            }

            if (self::isOperand($word)) {
                return str_contains($word->get(), $rule->operandContains->get());
            }
        }

        return false;
    }
}
