<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Texts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;
use Tests\Architecture\Support\NameWordSplitter;

/**
 * Makes the key of a text from the place it is written: core or the domain, the folders that say something, the class
 * without the ending that names its role, and the member.
 */
final class TextKeyName
{
    /**
     * The first part of every key a page in the browser looks up, after its owner.
     */
    public const string FRONTEND = 'frontend';

    /**
     * The folders that say nothing about the text.
     */
    private const array SILENT_FOLDERS = [
        'actions',
        'components',
        'composables',
        'concerns',
        'contracts',
        'data',
        'dtos',
        'enums',
        'exceptions',
        'http',
        'js',
        'layouts',
        'models',
        'partials',
        'providers',
        'resolvers',
        'resources',
        'src',
        'support',
    ];

    /**
     * The last words of a class that only name its role.
     */
    private const array ROLE_WORDS = [
        'component',
        'controller',
        'data',
        'domain',
        'factory',
        'handler',
        'layout',
        'listener',
        'model',
        'page',
        'provider',
        'reader',
        'resolver',
        'writer',
    ];

    /**
     * The members that say nothing about the text.
     */
    private const array SILENT_MEMBERS = [
        'build',
        'construct',
        'from',
        'handle',
        'item_of',
        'make',
        'message',
        'of',
        'payload',
        'render',
        'resolve',
        'rules',
        'schema',
        'value',
    ];

    /**
     * The key of a text in these members of the class, from the method inwards; a text in no named class is the core's.
     *
     * @param  list<string>  $members
     * @param  Option<string>  $class
     * @return string
     */
    public static function ofClass(array $members, Option $class = new None()): string
    {
        $segments = $class->map(self::namespaceSegmentsOf(...))->getOrElse([]);
        $owner = array_shift($segments);

        if ($owner === 'Domain') {
            $owner = array_shift($segments);
            $owner = $owner === 'Core' ? array_shift($segments) : $owner;
        } else {
            $owner = 'core';
        }

        return self::join($owner, $segments, $members);
    }

    /**
     * The parts of a class's full name.
     *
     * @param  string  $class
     * @return list<string>
     */
    private static function namespaceSegmentsOf(string $class): array
    {
        return explode('\\', $class);
    }

    /**
     * The key of a text in a frontend file, named by the text's first words.
     */
    public static function ofFrontendFile(string $relativePath, string $slug): string
    {
        $withoutExtension = MatchRemover::remove('/\.(vue|ts)$/', $relativePath);
        $segments = explode('/', $withoutExtension);
        $owner = 'core';

        if ($segments[0] === 'domain') {
            $owner = $segments[1] === 'Core' ? $segments[2] : $segments[1];
            $segments = array_slice($segments, $segments[1] === 'Core' ? 3 : 2);
        }

        return self::join($owner, [self::FRONTEND, ...$segments], [$slug]);
    }

    /**
     * The owner, the folders that say something, the class's own words and the members, joined by dots.
     *
     * @param  string  $owner
     * @param  list<string>  $segments
     * @param  list<string>  $members
     * @return string
     */
    private static function join(string $owner, array $segments, array $members): string
    {
        $class = (string) array_pop($segments);
        $key = [self::snake($owner)];
        $folders = array_filter(array_map(self::snake(...), $segments), self::saysSomething(...));

        array_push($key, ...$folders);

        $key[] = self::classSegment($class, $key);

        $names = array_map(self::snake(...), $members);
        $saying = array_diff($names, self::SILENT_MEMBERS);

        array_push($key, ...$saying);

        return implode('.', self::withoutRepeats(array_filter($key)));
    }

    /**
     * The class without the words its role or a segment before it says already; empty when nothing is left.
     *
     * @param  string  $class
     * @param  list<string>  $before
     * @return string
     */
    private static function classSegment(string $class, array $before): string
    {
        $words = NameWordSplitter::of($class);

        while (count($words) > 1 && in_array(end($words), self::ROLE_WORDS, true)) {
            array_pop($words);
        }

        $wordsBefore = array_map(self::singular(...), explode('_', implode('_', $before)));
        $left = array_filter($words, static fn (string $word): bool => ! in_array(self::singular($word), $wordsBefore, true));

        return implode('_', $left);
    }

    /**
     * The segments without one that only repeats the segment before it.
     *
     * @param  array<int, string>  $segments
     * @return list<string>
     */
    private static function withoutRepeats(array $segments): array
    {
        $kept = [];

        foreach ($segments as $segment) {
            if ($segment !== end($kept)) {
                $kept[] = $segment;
            }
        }

        return $kept;
    }

    /**
     * @param  string  $folder
     * @return bool
     */
    private static function saysSomething(string $folder): bool
    {
        return ! in_array($folder, self::SILENT_FOLDERS, true);
    }

    /**
     * @param  string  $word
     * @return string
     */
    private static function singular(string $word): string
    {
        return rtrim($word, 's');
    }

    /**
     * @param  string  $name
     * @return string
     */
    private static function snake(string $name): string
    {
        return implode('_', NameWordSplitter::of(str_replace('-', '_', $name)));
    }
}
