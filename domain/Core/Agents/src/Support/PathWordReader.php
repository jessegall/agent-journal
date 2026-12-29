<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Lines\Dto\Argument;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use App\Engine\Shell\Lines\Dto\Redirect;

/**
 * Reads the words of one command that can name a path. The text a search looks for names none, and neither does a slash
 * alone given to a command that takes no folder, such as the separator of cut.
 */
final readonly class PathWordReader
{
    /**
     * The commands whose first word is the text they look for.
     */
    private const array SEARCHES = ['grep', 'egrep', 'fgrep', 'rg', 'ag', 'ack'];

    /**
     * The options of a search that names its text elsewhere or looks for none.
     */
    private const array OPTIONS_WITHOUT_TEXT = ['-f', '--file', '--files'];

    /**
     * The commands, next to the searches, that take a whole folder.
     */
    private const array FOLDER_COMMANDS = [
        'cd',
        'pushd',
        'ls',
        'tree',
        'find',
        'fd',
        'du',
        'rm',
        'cp',
        'mv',
        'ln',
        'rsync',
        'tar',
        'chmod',
        'chown',
    ];

    /**
     * The commands that run the command after them.
     */
    private const array CARRIERS = ['sudo', 'env', 'command', 'time', 'timeout', 'nice', 'nohup', 'xargs', 'git'];

    /**
     * The programs that run containers, whose arguments name paths of the machine and paths in a container.
     */
    private const array CONTAINER_PROGRAMS = ['docker', 'docker-compose', 'podman'];

    /**
     * The options of a container program whose next word is a volume.
     */
    private const array VOLUME_OPTIONS = ['-v', '--volume'];

    /**
     * The option of a container program whose next word is a mount.
     */
    private const string MOUNT_OPTION = '--mount';

    /**
     * The options of a container program whose next word is a folder in the container.
     */
    private const array FOLDER_OPTIONS = ['-w', '--workdir'];

    /**
     * The folder that holds every other folder.
     */
    private const string ROOT = '/';

    /**
     * The words that can name a path, the targets of the redirects included.
     *
     * @param  CommandSegment  $segment
     * @return list<string>
     */
    public static function read(CommandSegment $segment): array
    {
        $words = array_map(static fn (Argument $argument): Option => $argument->literal(), $segment->arguments);
        $carried = self::carriedCommandIn($segment, $words);
        $command = $carried->flatMap(static fn (int $index): Option => $words[$index])->orElse($segment->programName());

        $arguments = self::argumentsOf($words, $command, $carried);

        return [...$arguments, ...self::targetsOf($segment->redirects)];
    }

    /**
     * The files the redirects name; one that is only known when the line runs is left out.
     *
     * @param  list<Redirect>  $redirects
     * @return list<string>
     */
    public static function targetsOf(array $redirects): array
    {
        return self::literalsOf(array_map(
            static fn (Redirect $redirect): Option => $redirect->target->literal(),
            $redirects,
        ));
    }

    /**
     * The index of the command another one runs, such as the grep after xargs; none for a command that runs no other.
     *
     * @param  CommandSegment  $segment
     * @param  list<Option<string>>  $words
     * @return Option<int>
     */
    private static function carriedCommandIn(CommandSegment $segment, array $words): Option
    {
        if (! self::isAmong(self::CARRIERS, $segment->programName())) {
            return new None();
        }

        $known = [...self::SEARCHES, ...self::FOLDER_COMMANDS, ...self::CONTAINER_PROGRAMS];

        return Option::fromValue(array_find_key($words, self::isAmong($known, ?)));
    }

    /**
     * Whether the command, written with its folder or without it, is one of the names.
     *
     * @param  list<string>  $names
     * @param  Option<string>  $command
     * @return bool
     */
    private static function isAmong(array $names, Option $command = new None()): bool
    {
        return $command->map(basename(...))->filter(in_array(?, $names, true))->isDefined();
    }

    /**
     * The arguments of the command that can name a path.
     *
     * @param  list<Option<string>>  $words
     * @param  Option<string>  $command
     * @param  Option<int>  $carried  the index of the command among the words, when another one runs it
     * @return list<string>
     */
    private static function argumentsOf(
        array $words,
        Option $command = new None(),
        Option $carried = new None(),
    ): array {
        if (self::isAmong(self::CONTAINER_PROGRAMS, $command)) {
            return self::ofTheMachine(self::literalsOf($words), $words);
        }

        if (self::isAmong(self::SEARCHES, $command)) {
            return self::literalsOf(self::withoutSearchedText($words, $carried));
        }

        $literals = self::literalsOf($words);

        if (self::isAmong(self::FOLDER_COMMANDS, $command)) {
            return $literals;
        }

        return array_values(array_filter($literals, self::isMoreThanRoot(...)));
    }

    /**
     * The words of a container program that name paths of the machine: of a volume or a mount only its source, and
     * nothing of a folder or a file inside a container. A source that is the root folder stays.
     *
     * @param  list<string>  $written  the words that are written out
     * @param  list<Option<string>>  $words
     * @return list<string>
     */
    private static function ofTheMachine(array $written, array $words): array
    {
        $copies = in_array('cp', $written, true);
        $kept = [];
        $option = '';

        foreach ($words as $word) {
            if ($word->isEmpty()) {
                $option = '';

                continue;
            }

            [$named, $option] = self::namedBy($word->get(), $option, $copies);

            array_push($kept, ...$named);
        }

        return $kept;
    }

    /**
     * The paths of the machine one word of a container program names, and the option that takes the word after it.
     *
     * @param  string  $word
     * @param  string  $option  the option before this word that takes it; blank for none
     * @param  bool  $copies  whether the command copies files
     * @return array{list<string>, string}
     */
    private static function namedBy(string $word, string $option, bool $copies): array
    {
        if (in_array($option, self::VOLUME_OPTIONS, true)) {
            return [[self::sourceOfVolume($word)], ''];
        }

        if ($option === self::MOUNT_OPTION) {
            return [self::sourcesOfMount($word), ''];
        }

        if (in_array($option, self::FOLDER_OPTIONS, true)) {
            return [[], ''];
        }

        if (in_array($word, [...self::VOLUME_OPTIONS, self::MOUNT_OPTION, ...self::FOLDER_OPTIONS], true)) {
            return [[], $word];
        }

        if (str_starts_with($word, '--volume=')) {
            return [[self::sourceOfVolume(substr($word, strlen('--volume=')))], ''];
        }

        if (str_starts_with($word, '--mount=')) {
            return [self::sourcesOfMount(substr($word, strlen('--mount='))), ''];
        }

        $isLeftOut = str_starts_with($word, '--workdir=') || ($copies && self::isInContainer($word));

        return [$isLeftOut || ! self::isMoreThanRoot($word) ? [] : [$word], ''];
    }

    /**
     * The part of a volume before its first colon, the folder of the machine.
     */
    private static function sourceOfVolume(string $volume): string
    {
        $source = explode(':', $volume, 2)[0];

        return $source === '' ? $volume : $source;
    }

    /**
     * The sources a mount names.
     *
     * @return list<string>
     */
    private static function sourcesOfMount(string $mount): array
    {
        preg_match_all('/(?:^|,)(?:source|src)=([^,]*)/', $mount, $found);

        return $found[1];
    }

    /**
     * Whether a word of a copy names a file in a container, such as web:/app.
     */
    private static function isInContainer(string $word): bool
    {
        return preg_match('/^[^\/.~:-][^\/:]*:/', $word) === 1;
    }

    /**
     * The words without the text the search looks for: the first after it that is no option and no number of one. A text
     * known only when the line runs counts as one.
     *
     * @param  list<Option<string>>  $words
     * @param  Option<int>  $search  the index of the search among the words
     * @return list<Option<string>>
     */
    private static function withoutSearchedText(array $words, Option $search = new None()): array
    {
        if (array_intersect(self::literalsOf($words), self::OPTIONS_WITHOUT_TEXT) !== []) {
            return $words;
        }

        $start = $search->map(static fn (int $index): int => $index + 1)->getOrElse(0);

        foreach (array_slice($words, $start, preserve_keys: true) as $index => $word) {
            if ($word->filter(self::isOptionOrNumber(...))->isEmpty()) {
                unset($words[$index]);

                break;
            }
        }

        return array_values($words);
    }

    /**
     * Whether the word is an option or a number.
     */
    private static function isOptionOrNumber(string $word): bool
    {
        return str_starts_with($word, '-') || ctype_digit($word);
    }

    /**
     * Whether the word is more than the root folder alone, also as the value of an option.
     */
    private static function isMoreThanRoot(string $word): bool
    {
        return $word !== self::ROOT && ! str_ends_with($word, '='.self::ROOT);
    }

    /**
     * The words that are written out.
     *
     * @param  list<Option<string>>  $words
     * @return list<string>
     */
    private static function literalsOf(array $words): array
    {
        $literals = [];

        foreach ($words as $word) {
            array_push($literals, ...$word);
        }

        return $literals;
    }
}
