<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\Reflector;
use Illuminate\Filesystem\Filesystem;

/**
 * Keeps class declarations and autoload results without keeping any running domain.
 */
final class DomainClassFacts
{
    /**
     * @var array<string, Option<string>>
     */
    private array $missing = [];

    /**
     * @var array<class-string, list<class-string<Domain>>>
     */
    private array $optional = [];

    /**
     * @var array<class-string, Registers>
     */
    private array $registrations = [];

    /**
     * @var array<string, list<string>>
     */
    private array $core = [];

    /**
     * The type preventing the declaration from loading, if there is one.
     *
     * @param  string  $class
     * @return Option<string>
     */
    public function missingFrom(string $class): Option
    {
        return $this->missing[$class] ??= Reflector::missingTypeOf($class);
    }

    /**
     * The optional domains named by the declaration.
     *
     * @param  class-string  $class
     * @param  ReflectorFactory  $reflectors
     * @return list<class-string<Domain>>
     */
    public function optionalFor(string $class, ReflectorFactory $reflectors): array
    {
        if (! isset($this->optional[$class])) {
            $domains = [];

            foreach ($reflectors->make($class)->attributes(RequiresOptionalDomain::class) as $mark) {
                $domains[] = $mark->domain;
            }

            $this->optional[$class] = $domains;
        }

        return $this->optional[$class];
    }

    /**
     * The classes a declaration registers with the journal.
     *
     * @param  class-string  $class
     * @param  ReflectorFactory  $reflectors
     * @return Registers
     */
    public function registrationOf(string $class, ReflectorFactory $reflectors): Registers
    {
        return $this->registrations[$class] ??= $reflectors->make($class)->attribute(Registers::class);
    }

    /**
     * The class names of the core domains in the given folder.
     *
     * @param  string  $folder
     * @param  Filesystem  $files
     * @return list<string>
     */
    public function coreClassesIn(string $folder, Filesystem $files): array
    {
        if (! isset($this->core[$folder])) {
            $names = array_map(basename(...), $files->directories($folder));

            $this->core[$folder] = array_values(
                array_map(static fn (string $name): string => "Domain\\Core\\{$name}\\{$name}Domain", $names),
            );
        }

        return $this->core[$folder];
    }
}
