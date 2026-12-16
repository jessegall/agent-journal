<?php

declare(strict_types=1);

namespace Domain\Toolkits\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A change to the toolkit catalogue that was refused, with what to do instead.
 */
final class ToolkitRefused extends DomainRefusal
{
    /**
     * Refuses a change to an entry that ships with the journal.
     */
    public static function shipped(): self
    {
        return new self('toolkit.shipped', __('toolkits.refused.shipped'));
    }

    /**
     * Refuses a change to an archived entry.
     */
    public static function archived(): self
    {
        return new self('toolkit.archived', __('toolkits.refused.archived'));
    }

    /**
     * Refuses a change made from a version older than the entry's.
     */
    public static function stale(): self
    {
        return new self('toolkit.stale', __('toolkits.refused.stale'));
    }

    /**
     * Refuses to archive an entry profiles or kits still use.
     */
    public static function inUse(int $count): self
    {
        return new self('toolkit.in_use', trans_choice('toolkits.refused.in_use', $count));
    }

    /**
     * Refuses a definition that does not hold exactly the keys of its type.
     */
    public static function definitionKeys(): self
    {
        return new self('toolkit.definition_keys', __('toolkits.refused.definition_keys'));
    }

    /**
     * Refuses a kit that reaches itself again along the path.
     *
     * @param  list<string>  $path
     * @param  string  $key
     * @return self
     */
    public static function cycle(array $path, string $key): self
    {
        return new self('toolkit.cycle', __('toolkits.refused.cycle', ['path' => self::pathOf([...$path, $key])]));
    }

    /**
     * Refuses a pin the catalogue does not hold, or holds archived.
     *
     * @param  list<string>  $path
     * @param  string  $pin
     * @return self
     */
    public static function missing(array $path, string $pin): self
    {
        return new self('toolkit.missing', __('toolkits.refused.missing', ['path' => self::pathOf([...$path, $pin])]));
    }

    /**
     * Refuses an entry of a type its parent may not name.
     *
     * @param  list<string>  $path
     * @param  string  $pin
     * @return self
     */
    public static function wrongType(array $path, string $pin): self
    {
        $where = self::pathOf([...$path, $pin]);

        return new self('toolkit.wrong_type', __('toolkits.refused.wrong_type', ['path' => $where]));
    }

    /**
     * Refuses two versions of one entry in one choice.
     */
    public static function mixedVersions(string $key, int $first, int $second): self
    {
        return new self('toolkit.mixed_versions', __('toolkits.refused.mixed_versions', [
            'key' => $key,
            'first' => $first,
            'second' => $second,
        ]));
    }

    /**
     * Refuses a choice deeper, wider or with more links than the catalogue allows.
     *
     * @param  list<string>  $path
     * @return self
     */
    public static function tooLarge(array $path): self
    {
        return new self('toolkit.too_large', __('toolkits.refused.too_large', ['path' => self::pathOf($path)]));
    }

    /**
     * Refuses a program name that cannot be a command, or that the agent's image already holds.
     */
    public static function programName(string $name): self
    {
        return new self('toolkit.program_name', __('toolkits.refused.program_name', ['name' => $name]));
    }

    /**
     * Refuses a program two tools of one choice offer.
     */
    public static function programTwice(string $name, string $first, string $second): self
    {
        return new self('toolkit.program_twice', __('toolkits.refused.program_twice', [
            'name' => $name,
            'first' => $first,
            'second' => $second,
        ]));
    }

    /**
     * Refuses a tool argument longer than its limit or holding a control character.
     */
    public static function argument(string $pin): self
    {
        return new self('toolkit.argument', __('toolkits.refused.argument', ['pin' => $pin]));
    }

    /**
     * Refuses a choice whose install steps share no platform.
     */
    public static function platforms(): self
    {
        return new self('toolkit.platforms', __('toolkits.refused.platforms'));
    }

    /**
     * The path as the refusal names it, such as web-dev@1 > search@2 > rg@1.
     *
     * @param  list<string>  $path
     * @return string
     */
    private static function pathOf(array $path): string
    {
        return implode(' > ', $path);
    }
}
