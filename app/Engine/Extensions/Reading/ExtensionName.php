<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Reading;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\ExtensionRoot;
use App\Engine\Options\Option;
use Illuminate\Support\Str;

/**
 * The names that follow from a package name <maker>/<name>: its key, the namespaces of its classes, its domain and the
 * class that lists the domains of one with several.
 */
final class ExtensionName extends JournalDto
{
    private const string PACKAGE_PATTERN = '~^[a-z0-9]([a-z0-9_.-]*[a-z0-9])?/[a-z0-9]([a-z0-9-]*[a-z0-9])?$~D';

    private function __construct(
        public readonly string $package,
        public readonly string $key,
        private readonly ExtensionRoot $root,
    ) {}

    /**
     * The names of the package; none for a name that is not <maker>/<name>.
     *
     * @param  string  $package
     * @return Option<self>
     */
    public static function of(string $package): Option
    {
        $isName = preg_match(self::PACKAGE_PATTERN, $package) === 1;

        $key = Str::after($package, '/');

        return Option::when(
            $isName,
            static fn (): self => new self($package, $key, ExtensionRoot::of(Str::studly($key))),
        );
    }

    /**
     * The same names for an extension of several domains whose composer.json declares these namespaces.
     *
     * @param  list<string>  $namespaces
     * @return self
     */
    public function declaring(array $namespaces): self
    {
        return clone ($this, ['root' => ExtensionRoot::declaredFor($this->studly(), $namespaces)]);
    }

    /**
     * The same names under the maker of another extension's root.
     */
    public function byMakerOf(self $other): self
    {
        return clone ($this, ['root' => $other->root->renamed($this->studly())]);
    }

    /**
     * The same names for an extension that lists these domains, whose root they give.
     *
     * @param  list<string>  $domains
     * @return self
     */
    public function listing(array $domains): self
    {
        $listed = array_find($domains, DomainFolder::isListedOfExtension(...));

        if ($listed === null) {
            return $this;
        }

        return new self($this->package, $this->key, ExtensionRoot::ofDomainClass($listed));
    }

    /**
     * The key in studly case.
     */
    public function studly(): string
    {
        return Str::studly($this->key);
    }

    /**
     * The namespace of its classes.
     */
    public function namespace(): string
    {
        return "Domain\\{$this->studly()}\\";
    }

    /**
     * The class of its domain.
     */
    public function domainClass(): string
    {
        return "{$this->namespace()}{$this->studly()}Domain";
    }

    /**
     * The file of its domain, from the root of the package.
     */
    public function domainFile(): string
    {
        return "src/{$this->studly()}Domain.php";
    }

    /**
     * The namespace of the classes of one with several domains.
     */
    public function bundleNamespace(): string
    {
        return $this->root->namespace;
    }

    /**
     * Every namespace its classes can stand in.
     *
     * @return list<string>
     */
    public function namespaces(): array
    {
        return [$this->namespace(), $this->bundleNamespace()];
    }

    /**
     * The class that lists the domains of one with several.
     */
    public function extensionClass(): string
    {
        return $this->root->extensionClass();
    }

    /**
     * The file of that class, from the root of the package.
     */
    public function extensionFile(): string
    {
        return "src/{$this->studly()}Extension.php";
    }
}
