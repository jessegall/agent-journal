<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\Contracts\Extension;
use App\Engine\Domains\DomainFolder;
use App\Engine\Options\Option;

/**
 * A class name or namespace of a domain, read by the rules that keep the borders between domains.
 */
final readonly class DomainClass
{
    /**
     * A domain of the journal or of a package of one domain, also below the namespace of a fixture.
     */
    private const string JOURNAL_PATTERN = '/^((?:.*?\\\\)?)(Domain\\\\(?:Core\\\\)?\w+)(?:\\\\(.*))?$/';

    /**
     * @param  string  $name  the name of the domain, such as Notes, or both names for one of a package of several
     * @param  string  $module  the namespace up to and with the domain
     * @param  string  $rest  what follows it, empty for the namespace of the domain itself
     */
    private function __construct(
        public string $name,
        public string $module,
        public string $rest,
    ) {}

    /**
     * The class or namespace as one of a domain; none for one of no domain.
     *
     * @return Option<self>
     */
    public static function of(string $class): Option
    {
        $ofExtension = self::ofExtension($class);

        if ($ofExtension->isDefined() || preg_match(self::JOURNAL_PATTERN, $class, $found) !== 1) {
            return $ofExtension;
        }

        $name = DomainFolder::nameOf("{$found[2]}\\Domain");

        return Option::fromValue(new self($name, $found[1].$found[2], $found[3] ?? ''));
    }

    /**
     * The class or namespace as one of a domain of an extension of several, also below the namespace of a fixture.
     *
     * @return Option<self>
     */
    private static function ofExtension(string $class): Option
    {
        $segments = explode('\\', $class);
        $last = $segments[0] === 'Tests' ? count($segments) - 2 : 0;

        for ($at = 0; $at <= $last && $at + 1 < count($segments); $at++) {
            $extension = implode('\\', array_slice($segments, 0, $at + 1));

            if (! is_subclass_of("{$extension}\\{$segments[$at]}Extension", Extension::class)) {
                continue;
            }

            $module = "{$extension}\\{$segments[$at + 1]}";

            if (str_ends_with($segments[$at + 1], 'Extension') && count($segments) === $at + 2) {
                break;
            }

            $rest = implode('\\', array_slice($segments, $at + 2));

            return Option::fromValue(new self($segments[$at].$segments[$at + 1], $module, $rest));
        }

        return Option::fromValue(null);
    }

    /**
     * The name of the domain of the class; empty outside every domain.
     */
    public static function nameIn(string $class): string
    {
        return self::of($class)->map(static fn (self $found): string => $found->name)->getOrElse('');
    }

    /**
     * The namespace of the domain of a class in it; empty outside every domain and for the namespace itself.
     */
    public static function moduleIn(string $class): string
    {
        return self::of($class)
            ->filter(static fn (self $found): bool => $found->rest !== '')
            ->map(static fn (self $found): string => $found->module)
            ->getOrElse('');
    }
}
