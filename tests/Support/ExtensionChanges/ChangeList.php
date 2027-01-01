<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

use Illuminate\Support\Str;
use Tests\Architecture\Support\DomainClass;

/**
 * The list of changes of one update as Markdown, and what such a list names.
 */
final class ChangeList
{
    /**
     * Where the lists are kept, from the journal's folder.
     */
    public const string FOLDER = 'docs/extension-development/changes';

    private const string BREAKING = '## Change your code';

    private const string ADDED = '## New';

    private const string OPTIONS = '## New options';

    /**
     * @param  string  $title
     * @param  list<Change>  $changes
     * @param  list<string>  $contributions
     * @return string
     */
    public static function write(string $title, array $changes, array $contributions = []): string
    {
        $breaking = array_values(array_filter($changes, static fn (Change $change): bool => $change->isBreaking));
        $options = array_filter($changes, static fn (Change $change): bool => $change->isOption);
        $added = array_filter($changes, static fn (Change $change): bool => ! $change->isBreaking && ! $change->isOption);
        $lines = ["# {$title}", '', ...self::summary($breaking), '', self::BREAKING, ''];

        foreach ($breaking as $change) {
            array_push($lines, ...self::beforeAndAfter($change));
        }

        $lines = [...$lines, ...($breaking === [] ? ['Nothing.'] : []), '', self::ADDED, ''];

        foreach ($added as $change) {
            $lines[] = "- `{$change->door}`: `{$change->after}`";
        }

        $lines = [...$lines, ...($added === [] ? ['Nothing.'] : []), '', self::OPTIONS, ''];

        foreach ($options as $change) {
            array_push($lines, ...self::beforeAndAfter($change));
        }

        array_push($lines, ...($options === [] ? ['Nothing.'] : []));

        if ($contributions !== []) {
            array_push($lines, '', '## New behind contracts your extension may add up', '');
            $lines[] = 'An extension that counts these must follow their reload events.';
            array_push($lines, '', ...$contributions);
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * The number of changes that stop working, and which of them in each domain.
     *
     * @param  list<Change>  $breaking
     * @return list<string>
     */
    private static function summary(array $breaking): array
    {
        $domains = [];

        foreach ($breaking as $change) {
            [$class, $member] = array_pad(explode('::', $change->door, 2), 2, '');
            $short = basename(str_replace('\\', '/', $class));
            $domains[self::domainOf($class)][] = $member === '' ? "`{$short}`" : "`{$short}::{$member}`";
        }

        ksort($domains);

        $count = count($breaking);
        $lines = [$count === 1 ? '1 thing stops working.' : "{$count} things stop working."];

        if ($domains !== []) {
            $lines[] = '';
        }

        foreach ($domains as $domain => $doors) {
            $lines[] = "- **{$domain}** (".count($doors).'): '.implode(', ', $doors);
        }

        return $lines;
    }

    /**
     * The domain of a class or component, Journal for what stands in the base.
     */
    private static function domainOf(string $class): string
    {
        if (str_starts_with($class, '@domain/')) {
            return Str::studly(explode('/', $class)[1]);
        }

        $domain = DomainClass::nameIn($class);

        return $domain === '' ? 'Journal' : $domain;
    }

    /**
     * @return list<string>
     */
    private static function beforeAndAfter(Change $change): array
    {
        if ($change->before === '' && $change->isBreaking) {
            [$owner, $member] = explode('::', $change->door, 2);
            $name = basename(str_replace('\\', '/', $owner), '.vue');

            if (str_starts_with($member, 'prop ')) {
                $prop = substr($member, 5);

                return ["- `{$change->door}`: Pass `{$prop}` from your page on to `{$name}`."];
            }

            return ["- `{$change->door}`: Add `{$change->after}` to your implementation of `{$name}`."];
        }

        return [
            "- `{$change->door}`",
            '  - Before: '.($change->before === '' ? 'nothing, you must give it now' : "`{$change->before}`"),
            '  - After: '.($change->after === '' ? 'removed' : "`{$change->after}`"),
        ];
    }

    /**
     * The line of each changed door under "Change your code", by the door.
     *
     * @return array<string, int>
     */
    public static function changedDoors(string $markdown): array
    {
        $doors = [];
        $isBreaking = false;

        foreach (explode("\n", $markdown) as $index => $line) {
            if (str_starts_with($line, '## ')) {
                $isBreaking = $line === self::BREAKING;
            } elseif ($isBreaking && str_starts_with($line, '- `')) {
                $doors[explode('`', $line)[1]] ??= $index + 1;
            }
        }

        return $doors;
    }
}
