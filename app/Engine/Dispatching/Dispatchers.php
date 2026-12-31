<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use App\Engine\Dispatching\Exceptions\DispatcherRefused;
use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\Reflector;

/**
 * The checked dispatchers of this program, each made once, by its key.
 */
final class Dispatchers
{
    /**
     * A key is short and holds nothing a notice or an array literal reads as a separator.
     */
    private const string KEY_PATTERN = '/^[a-z0-9][a-z0-9.-]{0,99}$/';

    /**
     * @var array<string, JournalWorker>
     */
    private array $workers = [];

    private bool $isSealed = false;

    public function __construct(private readonly ReflectorFactory $reflectors) {}

    /**
     * Adds a dispatcher of the class under the key, before the engine starts.
     *
     * @param  class-string<JournalWorker>  $class
     * @param  string  $key
     *
     * @throws DispatcherRefused
     */
    public function register(string $class, string $key): void
    {
        $this->assertOpen($class);
        $this->assertKey($class, $key);
        $this->assertBare($class);

        $this->workers[$key] = new $class($key);
    }

    /**
     * Ends registration.
     */
    public function seal(): void
    {
        $this->isSealed = true;
    }

    /**
     * The key of every dispatcher, in a stable order.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        $keys = array_keys($this->workers);

        sort($keys);

        return $keys;
    }

    /**
     * The dispatcher of the key; none for a key that is not registered.
     *
     * @param  string  $key
     * @return Option<JournalWorker>
     */
    public function ofKey(string $key): Option
    {
        return Option::fromArraysValue($this->workers, $key);
    }

    /**
     * Refuses a dispatcher that comes after the engine started.
     */
    private function assertOpen(string $class): void
    {
        throw_if($this->isSealed, DispatcherRefused::afterStart($class));
    }

    /**
     * Refuses a key that is not allowed or taken.
     */
    private function assertKey(string $class, string $key): void
    {
        throw_unless(preg_match(self::KEY_PATTERN, $key) === 1, DispatcherRefused::badKey($class, $key));
        throw_if(isset($this->workers[$key]), DispatcherRefused::keyTaken($class, $key));
    }

    /**
     * A dispatcher is a final readonly class with an empty body, so a tick can never run code of its own.
     *
     * @param  class-string<JournalWorker>  $class
     * @return void
     */
    private function assertBare(string $class): void
    {
        $reflector = $this->reflectors->make($class);

        throw_unless($this->isBare($reflector), DispatcherRefused::notBare($class));
    }

    /**
     * Whether the class is final, readonly and adds nothing to the base it extends.
     *
     * @param  Reflector<JournalWorker>  $reflector
     * @return bool
     */
    private function isBare(Reflector $reflector): bool
    {
        $base = $this->reflectors->make(JournalWorker::class);

        return $reflector->isFinal()
            && $reflector->isReadOnly()
            && $reflector->traits() === []
            && $reflector->declaredProperties() === []
            && $this->hasOnlyInheritedMethods($reflector)
            && $reflector->parent()->filter($base->equals(...))->isDefined();
    }

    /**
     * Whether every method of the class is one it inherits.
     *
     * @param  Reflector<JournalWorker>  $reflector
     * @return bool
     */
    private function hasOnlyInheritedMethods(Reflector $reflector): bool
    {
        foreach ($reflector->methods() as $method) {
            if ($method->declaringClass()->equals($reflector)) {
                return false;
            }
        }

        return true;
    }
}
