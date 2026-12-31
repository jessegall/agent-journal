<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Contracts\CommandRequestReceiver;
use Domain\Scripts\States\ScriptsRootState;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Requires each state event receiver to name its actors, except for the Scripts subscription receiver. A requested
 * command is no event: only the stack of the actor that runs it is asked. A receiver whose event is no bus message never
 * gets it, as states are sent bus messages alone.
 *
 * @extends CodeValidator<string>
 */
final readonly class StateEventActorValidator extends CodeValidator
{
    #[Override]
    public function key(): string
    {
        return 'state-event-actors:2';
    }

    #[Override]
    public function message(): string
    {
        return 'Make the event a BusMessage, name the actors when raising it and mark its receiver with #[ForActor].';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $parent = $class->extends?->toString();

            if ($parent === null || ! ParsedFile::matchesType($parent, ActorState::class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                if ($this->receivesEvent($method) && ! $this->namesActors($class, $method)) {
                    $findings[] = "{$file->path}:{$method->getStartLine()} {$method->name} needs #[ForActor]";
                }

                if ($this->takesNoBusMessage($class, $method)) {
                    $findings[] = "{$file->path}:{$method->getStartLine()} {$method->name} takes no BusMessage";
                }
            }
        }

        return $findings;
    }

    /**
     * Whether the signature registers a receiver for a particular event.
     */
    private function receivesEvent(ClassMethod $method): bool
    {
        $name = $method->name->toString();
        $type = $method->params[0]->type ?? null;

        if ($type instanceof NullableType) {
            $type = $type->type;
        }

        $takesOne = str_starts_with($name, 'on') && count($method->params) === 1 && $type instanceof Name;

        if (! $takesOne || ! ParsedFile::matchesType($type->toString(), BusMessage::class)) {
            return false;
        }

        $isCommandRequest = $name === CommandRequestReceiver::METHOD
            && ParsedFile::matchesType($type->toString(), Command::class);

        return ! $isCommandRequest;
    }

    /**
     * Whether the method waits for an event that is never sent to a state.
     */
    private function takesNoBusMessage(Class_ $class, ClassMethod $method): bool
    {
        $type = $method->params[0]->type ?? null;

        return $type instanceof Name
            && $this->namesActors($class, $method)
            && ! ParsedFile::matchesType($type->toString(), BusMessage::class);
    }

    /**
     * Whether delivery is scoped by the event or by Scripts subscriptions.
     */
    private function namesActors(Class_ $class, ClassMethod $method): bool
    {
        if ($class->namespacedName?->toString() === ScriptsRootState::class && $method->name->toString() === 'onEvent') {
            return true;
        }

        $attributes = NodeIndex::findInstanceOf($method->attrGroups, Attribute::class);

        return array_any(
            $attributes,
            static fn (Attribute $attribute): bool => $attribute->name->toString() === ForActor::class,
        );
    }

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [new FixtureCase(
                    'event receivers need an actor and an event that is sent',
                    ['tests/Fixtures/StateEventActors'],
                    [
                        'tests/Fixtures/StateEventActors/WaitState.php:14 onUnscoped needs #[ForActor]',
                        'tests/Fixtures/StateEventActors/WaitState.php:30 onUndelivered takes no BusMessage',
                    ],
                )];
            }
        };
    }
}
