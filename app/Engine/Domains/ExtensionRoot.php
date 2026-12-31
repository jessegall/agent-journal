<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\Contracts\Extension;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The namespace the classes of an extension of several domains stand under, <Name>\ or <Maker>\<Name>\, with the name of
 * the extension, which is its last part.
 */
final class ExtensionRoot extends JournalDto
{
    /**
     * The roots no extension has: those of the journal's own code.
     */
    private const array OF_THE_JOURNAL = ['App', 'Domain'];

    /**
     * The most parts a root has: a maker and a name.
     */
    private const int PART_LIMIT = 2;

    /**
     * @param  string  $namespace  with a backslash at its end
     * @param  string  $name
     */
    private function __construct(
        public readonly string $namespace,
        public readonly string $name,
    ) {}

    /**
     * The root written as a namespace, with or without a backslash at its end.
     */
    public static function of(string $namespace): self
    {
        $parts = explode('\\', trim($namespace, '\\'));

        return new self(implode('\\', $parts).'\\', $parts[count($parts) - 1]);
    }

    /**
     * The root of the class or namespace, by the extension class that stands in it; none outside an extension of several.
     *
     * @param  string  $class
     * @return Option<self>
     */
    public static function find(string $class): Option
    {
        $parts = explode('\\', trim($class, '\\'));

        if (in_array($parts[0], self::OF_THE_JOURNAL, true)) {
            return new None();
        }

        for ($length = min(self::PART_LIMIT, count($parts)); $length > 0; $length--) {
            $root = self::of(implode('\\', array_slice($parts, 0, $length)));

            if (is_subclass_of($root->extensionClass(), Extension::class)) {
                return new Some($root);
            }
        }

        return new None();
    }

    /**
     * The root of a domain class <root><Domain>\<Domain>Domain as it is listed, loaded or not.
     */
    public static function ofDomainClass(string $class): self
    {
        return self::of(implode('\\', array_slice(explode('\\', $class), 0, -2)));
    }

    /**
     * The root of the extension of that name among the namespaces its composer.json declares; the name alone when none
     * of them is one of a maker.
     *
     * @param  string  $name
     * @param  list<string>  $namespaces
     * @return self
     */
    public static function declaredFor(string $name, array $namespaces): self
    {
        $pattern = '~^(?!(?:Domain|App|Extension)\\\\)(?:[A-Z][A-Za-z0-9]*\\\\)?'.preg_quote($name, '~').'\\\\$~D';

        $declared = array_find(
            $namespaces,
            static fn (string $namespace): bool => preg_match($pattern, $namespace) === 1,
        );

        return self::of($declared ?? $name);
    }

    /**
     * The root of an extension of that name by the same maker.
     */
    public function renamed(string $name): self
    {
        $maker = substr($this->namespace, 0, -strlen("{$this->name}\\"));

        return self::of($maker.$name);
    }

    /**
     * The class that lists the domains.
     */
    public function extensionClass(): string
    {
        return "{$this->namespace}{$this->name}Extension";
    }

    /**
     * The class of the domain of that folder.
     */
    public function domainClass(string $domain): string
    {
        return "{$this->namespace}{$domain}\\{$domain}Domain";
    }

    /**
     * The parts of a class name or namespace below the root; the first is the folder of its domain.
     *
     * @param  string  $class
     * @return list<string>
     */
    public function partsBelow(string $class): array
    {
        $below = substr($class, strlen($this->namespace));

        if ($below === '') {
            return [];
        }

        return explode('\\', $below);
    }

    /**
     * The name of the domain that the class below this root belongs to.
     */
    public function domainOf(string $class): string
    {
        return $this->partsBelow($class)[0];
    }
}
