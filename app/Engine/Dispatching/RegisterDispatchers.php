<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use App\Engine\Dispatching\Exceptions\DispatcherRefused;
use App\Engine\Domains\Contracts\Journal;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Str;

/**
 * Gives the engine the dispatchers of the journal and its running domains. A refused one is reported and left out.
 */
final readonly class RegisterDispatchers
{
    public function __construct(private Journal $journal, private ExceptionHandler $failures) {}

    /**
     * Registers each dispatcher under its key.
     */
    public function register(JournalEngine $engine): void
    {
        foreach ($this->journal->dispatchers()->all() as $dispatcher) {
            try {
                $engine->registerDispatcher($dispatcher->name, self::keyOf($dispatcher->name));
            } catch (DispatcherRefused $refused) {
                $this->failures->report($refused);
            }
        }
    }

    /**
     * The domain, named by the segment before the Dispatchers folder, and the class without its ending.
     */
    private static function keyOf(string $class): string
    {
        $namespace = Str::beforeLast($class, '\\');
        $domain = class_basename(Str::chopEnd($namespace, '\\Dispatchers'));
        $name = Str::chopEnd(class_basename($class), 'Dispatcher');

        return Str::kebab($domain).'.'.Str::kebab($name);
    }
}
