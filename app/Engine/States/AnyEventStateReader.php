<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\Contracts\AnyEventReceiver;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Container\Container;

/**
 * Finds the states that answer any event and have something to do for one.
 */
#[Singleton]
final readonly class AnyEventStateReader
{
    public function __construct(private StateTypeRegistry $types) {}

    /**
     * The names of those states for the event, each read once.
     *
     * @param  class-string<BusMessage>  $event
     * @return list<string>
     */
    public function namesWaitingFor(string $event): array
    {
        $builder = Container::getInstance()->make(StateBuilder::class);
        $names = [];

        foreach ($this->types->anyEventClasses() as $class) {
            $receiver = $builder->buildWithoutActor($class);

            if ($receiver instanceof AnyEventReceiver && $receiver->receivesEvent($event)) {
                $names[] = StateTypeRegistry::nameOfClass($class);
            }
        }

        return $names;
    }
}
