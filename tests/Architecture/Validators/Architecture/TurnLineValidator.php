<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use App\Engine\Sessions\Contracts\TurnForPerson;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Contracts\InboxTurn;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Jobs\ResumeCutOffTurn;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Jobs\TryTurnAgain;
use Domain\Core\Agents\Turns\CutOffTurnRunner;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Agents\Turns\MessageHandover;
use Domain\Core\Agents\Turns\NoticeHandover;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a class that puts work on the line of the turns, or a queued class that carries a message or a turn, beside the
 * ones that still do. Each fact is "line<TAB>CountShelves".
 *
 * @extends CodeValidator<string>
 */
final readonly class TurnLineValidator extends CodeValidator
{
    /**
     * The classes that still use the line of the turns or carry a turn over a queue, each with why. The list only gets
     * shorter.
     */
    private const array LEFT = [
        'app/Engine/Recordings/ChainFollower.php' => 'Follows the jobs of the line to record them.',
        'app/Engine/Sessions/HeldTurns.php' => 'Counts the turns of the line that only wait.',
        'app/Engine/Sessions/TurnDispatcher.php' => 'Starts a worker for each turn on the line.',
        'app/Engine/Sessions/TurnOrder.php' => 'Puts the turns of people in front on the line.',
        'app/Engine/Sessions/WaitingTurnLine.php' => 'Holds the turns of a busy agent.',
        'domain/Core/Agents/src/Jobs/DeliverMessage.php' => 'Takes a message to its turn over the ordinary queue.',
        'domain/Core/Agents/src/Jobs/DeliverNotice.php' => 'Takes a notice to its turn over the ordinary queue.',
        'domain/Core/Agents/src/Jobs/FailEachLostStart.php' => 'Looks for turns that were lost.',
        'domain/Core/Agents/src/Jobs/ReplyToMessage.php' => 'Is a turn on messages.',
        'domain/Core/Agents/src/Jobs/ReplyToNotice.php' => 'Is a turn on a notice.',
        'domain/Core/Agents/src/Jobs/ResumeCutOffTurn.php' => 'Is a turn that goes on.',
        'domain/Core/Agents/src/Jobs/ResumeCutOffTurns.php' => 'Puts each cut off turn on the line.',
        'domain/Core/Agents/src/Jobs/StartForHeldNotices.php' => 'Puts a turn on the line for held work.',
        'domain/Core/Agents/src/Jobs/StartWithNotice.php' => 'Is a turn on held work.',
        'domain/Core/Agents/src/Jobs/TryTurnAgain.php' => 'Is a turn tried again.',
    ];

    /**
     * What a queued class names when it carries a message or a turn.
     */
    private const array CARRIED = [
        TurnForPerson::class,
        TurnQueue::class,
        InboxTurn::class,
        InboxTurnRunner::class,
        CutOffTurnRunner::class,
        MessageHandover::class,
        NoticeHandover::class,
        DeliverMessage::class,
        DeliverNotice::class,
        ReplyToMessage::class,
        ReplyToNotice::class,
        ResumeCutOffTurn::class,
        StartWithNotice::class,
        TryTurnAgain::class,
    ];

    /**
     * The methods and attributes whose argument names a queue or its connection.
     */
    private const array ROUTES = [
        'onConnection',
        'onQueue',
        'allOnConnection',
        'allOnQueue',
        'connection',
        Connection::class,
        Queue::class,
    ];

    /**
     * The properties that name a queue or its connection.
     */
    private const array ROUTE_PROPERTIES = ['connection', 'queue'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'turn-line:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if (self::usesLine($class) || self::isCarrier($class, $name)) {
                $faults[] = "{$class->getStartLine()}\t{$class->name}";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach ($facts as $path => $classes) {
            $file = Str::after($path, base_path().'/');

            if (isset(self::LEFT[$file])) {
                if ($classes === []) {
                    $faults[] = "{$file} no longer uses the line of the turns: take it out of LEFT";
                }

                continue;
            }

            foreach ($classes as $class) {
                [$line, $className] = explode("\t", $class);

                $faults[] = "{$file}:{$line} {$className}";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'No new work goes on the line of the turns, and no queued class carries a message or a turn. Raise an '
            .'event and let a state or a queue of its own take it. Never add a line to LEFT.';
    }

    /**
     * Whether the class is queued and names what carries a message or a turn.
     */
    private static function isCarrier(ClassLike $class, string $name): bool
    {
        if (! ParsedFile::isLoadable($name) || ! ParsedFile::matchesType($name, ShouldQueue::class)) {
            return false;
        }

        return array_any(
            NodeIndex::findInstanceOf([$class], Name::class),
            static fn (Name $named): bool => in_array($named->toString(), self::CARRIED, true),
        );
    }

    /**
     * Whether the class names the line of the turns, by its constant or by its name where a queue is chosen.
     */
    private static function usesLine(ClassLike $class): bool
    {
        return array_any(NodeIndex::findInstanceOf([$class], ClassConstFetch::class), self::isLineConstant(...))
            || array_any(NodeIndex::findInstanceOf([$class], Node::class), self::isRouteToLine(...));
    }

    /**
     * Whether the fetch reads the connection of the turns.
     */
    private static function isLineConstant(ClassConstFetch $fetch): bool
    {
        return $fetch->class instanceof Name
            && $fetch->class->toString() === TurnQueue::class
            && $fetch->name instanceof Identifier
            && $fetch->name->toString() === 'CONNECTION';
    }

    /**
     * Whether the node writes the name of the line where a queue or its connection is chosen.
     */
    private static function isRouteToLine(Node $node): bool
    {
        if ($node instanceof PropertyItem) {
            return self::isRouteProperty($node->name->toString()) && self::isLineName($node->default);
        }

        if ($node instanceof Assign && $node->var instanceof PropertyFetch && $node->var->name instanceof Identifier) {
            return self::isRouteProperty($node->var->name->toString()) && self::isLineName($node->expr);
        }

        if ($node instanceof MethodCall && $node->name instanceof Identifier) {
            return self::isRouteTo($node->name->toString(), $node->args);
        }

        if ($node instanceof Node\Attribute) {
            return self::isRouteTo($node->name->toString(), $node->args);
        }

        return false;
    }

    /**
     * Whether the method or attribute of that name chooses a queue and is given the name of the line.
     *
     * @param  string  $route
     * @param  array<int, mixed>  $arguments
     * @return bool
     */
    private static function isRouteTo(string $route, array $arguments): bool
    {
        return in_array($route, self::ROUTES, true) && array_any(
            $arguments,
            static fn (mixed $argument): bool => $argument instanceof Arg
                && self::isLineName($argument->value),
        );
    }

    /**
     * Whether the property of that name chooses a queue.
     */
    private static function isRouteProperty(string $property): bool
    {
        return in_array($property, self::ROUTE_PROPERTIES, true);
    }

    /**
     * Whether the value is the name of the line, written out.
     */
    private static function isLineName(Node|null $value): bool
    {
        return $value instanceof String_ && $value->value === 'turns';
    }

    // ----------[ Tests ]----------

    /**
     * A class that uses the line and a queued class that carries a turn are found, also by inheritance; a job on another
     * line is not.
     */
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
                return [
                    new FixtureCase(
                        'a class that uses the line or carries a turn over a queue is found, a job on another line is not',
                        ['tests/Fixtures/TurnLineJobs'],
                        [
                            'tests/Fixtures/TurnLineJobs/CountShelves.php:13 CountShelves',
                            'tests/Fixtures/TurnLineJobs/DustShelves.php:11 DustShelves',
                            'tests/Fixtures/TurnLineJobs/LabelShelves.php:12 LabelShelves',
                            'tests/Fixtures/TurnLineJobs/MoveShelves.php:14 MoveShelves',
                            'tests/Fixtures/TurnLineJobs/RelayShelves.php:13 RelayShelves',
                        ],
                    ),
                ];
            }
        };
    }
}
