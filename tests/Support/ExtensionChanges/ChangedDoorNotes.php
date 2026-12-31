<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

use Illuminate\Filesystem\Filesystem;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

/**
 * Which changed doors of the newest list an extension's files use.
 */
final class ChangedDoorNotes
{
    /**
     * One line for each changed door a file names, with the line of the list; none without a list.
     *
     * @param  list<string>  $files
     * @return list<string>
     */
    public static function of(string $journal, array $files): array
    {
        $filesystem = new Filesystem();
        $lists = $filesystem->glob("{$journal}/".ChangeList::FOLDER.'/*.md');

        if ($lists === []) {
            return [];
        }

        natsort($lists);

        $list = (string) end($lists);
        $doors = ChangeList::changedDoors($filesystem->get($list));
        $shown = substr($list, strlen("{$journal}/"));
        $notes = [];

        foreach ($files as $file) {
            $used = self::usedIn($file, $filesystem->get($file));

            foreach ($doors as $door => $line) {
                if ($used($door)) {
                    $notes[$door] ??= "{$door} changed, see {$shown}:{$line} (used in {$file})";
                }
            }
        }

        return array_values($notes);
    }

    /**
     * Whether the file uses a door: it names the class, and the member when the door is one.
     *
     * @return \Closure(string): bool
     */
    private static function usedIn(string $file, string $code): \Closure
    {
        if (! str_ends_with($file, '.php')) {
            return static fn (string $door): bool => str_starts_with($door, '@')
                && str_contains($code, explode('::', $door)[0]);
        }

        $statements = new ParserFactory()->createForNewestSupportedVersion()->parse($code) ?? [];
        $statements = new NodeTraverser(new NameResolver())->traverse($statements);
        $finder = new NodeFinder();
        $names = [];
        $members = [];

        foreach ($finder->findInstanceOf($statements, Name::class) as $name) {
            $names[$name->toString()] = true;
        }

        foreach ($finder->findInstanceOf($statements, Identifier::class) as $identifier) {
            $members[$identifier->toString()] = true;
        }

        return static function (string $door) use ($names, $members): bool {
            [$class, $member] = array_pad(explode('::', $door, 2), 2, '');

            return isset($names[$class])
                && ($member === '' || $member === '__construct' || isset($members[ltrim($member, '$')]));
        };
    }
}
