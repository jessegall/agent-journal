<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Exceptions\DriverKeyTaken;

/**
 * The classes of one kind by the key each is stored under, in the order they are listed; two of one key are refused.
 *
 * @template T of object
 */
abstract readonly class KeyedClassRegistry
{
    /**
     * @var array<string, class-string<T>>
     */
    protected array $classes;

    /**
     * @param  list<class-string<T>>  $classes
     */
    protected function __construct(array $classes)
    {
        $byKey = [];

        foreach ($classes as $class) {
            $key = static::keyOf($class);
            $holder = $byKey[$key] ?? null;

            if ($holder !== null) {
                throw DriverKeyTaken::by($key, $holder, $class);
            }

            $byKey[$key] = $class;
        }

        $this->classes = $byKey;
    }

    /**
     * The keys the classes are stored under.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->classes);
    }

    /**
     * The key the class is stored under.
     *
     * @param  class-string<T>  $class
     * @return string
     */
    abstract protected static function keyOf(string $class): string;
}
