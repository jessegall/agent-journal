<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Texts\UnseenCharacters;

/**
 * Goes over the finished text of a shared page once more: only inert tags and attributes, local anchors, and nothing a
 * reader cannot see or that names a record.
 */
final class SharedPageCheck
{
    private const string TAG = '~\G<(/?)([a-z][a-z0-9]*)((?: [a-z]+="[^"<>]*")*)(?: ?/)?>~';

    private const string ATTRIBUTE = '~ ([a-z]+)="([^"<>]*)"~';

    /**
     * The tags of the body, each with the pattern of the value of every attribute it may have.
     *
     * @var array<string, array<string, string>>
     */
    private const array TAGS = [
        'a' => ['href' => '/^#section-\d+$/'],
        'blockquote' => [],
        'br' => [],
        'code' => [],
        'del' => [],
        'div' => ['class' => '/^tableWrapper$/'],
        'em' => [],
        'h1' => ['id' => '/^section-\d+$/'],
        'h2' => ['id' => '/^section-\d+$/'],
        'h3' => ['id' => '/^section-\d+$/'],
        'h4' => ['id' => '/^section-\d+$/'],
        'h5' => ['id' => '/^section-\d+$/'],
        'h6' => ['id' => '/^section-\d+$/'],
        'hr' => [],
        'li' => ['class' => '/^deeper$/'],
        'nav' => [],
        'ol' => ['start' => '/^\d+$/'],
        'p' => ['class' => '/^summary$/'],
        'pre' => [],
        'strong' => [],
        'table' => [],
        'tbody' => [],
        'td' => ['align' => '/^(left|center|right)$/'],
        'th' => ['align' => '/^(left|center|right)$/'],
        'thead' => [],
        'tr' => [],
        'ul' => ['class' => '/^outline$/'],
    ];

    /**
     * Whether a part of a page holds nothing but what a reader may get.
     *
     * @param  string  $body
     * @param  list<string>  $hosts  the hosts the journal is opened at
     * @return bool
     */
    public static function passes(string $body, array $hosts): bool
    {
        if (! mb_check_encoding($body, 'UTF-8') || self::holdsUnseen($body)) {
            return false;
        }

        if (preg_match('/'.SharedText::RECORD_ID.'/i', $body) === 1) {
            return false;
        }

        if (new JournalAddresses($hosts)->standIn($body)) {
            return false;
        }

        $at = 0;
        $length = strlen($body);

        while ($at < $length) {
            $at += strcspn($body, '<', $at);

            if ($at >= $length) {
                break;
            }

            if (preg_match(self::TAG, $body, $found, 0, $at) !== 1 || ! self::isAllowed($found)) {
                return false;
            }

            $at += strlen($found[0]);
        }

        return true;
    }

    /**
     * Whether the text holds a character nobody sees, or a space that is not the plain one.
     */
    private static function holdsUnseen(string $body): bool
    {
        return preg_match(UnseenCharacters::IN_PROSE, $body) !== 0
            || preg_match(UnseenCharacters::OTHER_SPACES, $body) !== 0;
    }

    /**
     * Whether the tag and every attribute of it are on the list.
     *
     * @param  array<int, string>  $found  the whole tag, its slash, its name and its attributes
     * @return bool
     */
    private static function isAllowed(array $found): bool
    {
        [, $closing, $name, $attributes] = $found;

        if (! array_key_exists($name, self::TAGS) || ($closing === '/' && str_contains($attributes, ' '))) {
            return false;
        }

        preg_match_all(self::ATTRIBUTE, $attributes, $written, PREG_SET_ORDER);

        return array_all($written, static fn (array $one): bool => isset(self::TAGS[$name][$one[1]])
            && preg_match(self::TAGS[$name][$one[1]], $one[2]) === 1);
    }
}
