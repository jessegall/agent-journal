<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Reading;

use App\Engine\Data\JournalDto;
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

        return Option::when($isName, new self($package, Str::after($package, '/')));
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
        return "Extension\\{$this->studly()}\\";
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
        return "{$this->bundleNamespace()}{$this->studly()}Extension";
    }

    /**
     * The file of that class, from the root of the package.
     */
    public function extensionFile(): string
    {
        return "src/{$this->studly()}Extension.php";
    }
}
