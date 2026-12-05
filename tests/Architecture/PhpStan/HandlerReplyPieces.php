<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Decisions\ContextLine;
use App\States\Decisions\Decision;
use App\States\Decisions\MessageLine;
use PHPStan\Analyser\Scope;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * What the handler answer checks share: whether the scope is a command handler's handle method, the result its command
 * declares, and which parts are protocol parts that are no business value.
 */
final class HandlerReplyPieces
{
    /**
     * Protocol parts a handler gives the bus; none of them is a business value.
     */
    private const array PROTOCOL_PIECES = [
        Command::class,
        Event::class,
        AfterCommit::class,
        AgentState::class,
        Decision::class,
        ContextLine::class,
        MessageLine::class,
    ];

    /**
     * Parts that answer null when yielded: everything a handler gives that is no child command.
     */
    private const array NULL_REPLY_PIECES = [
        Event::class,
        AfterCommit::class,
        AgentState::class,
        Decision::class,
        ContextLine::class,
        MessageLine::class,
    ];

    /**
     * The result the command of the handler's handle method declares; none outside such a method.
     */
    public static function declaredResult(Scope $scope): Type|null
    {
        $function = $scope->getFunction();
        $class = $scope->getClassReflection();

        if ($function === null || $class === null || $function->getName() !== 'handle') {
            return null;
        }

        // A return or yield inside a closure answers that closure, not the handler.
        if ($scope->isInAnonymousFunction()) {
            return null;
        }

        if (! $class->implementsInterface(CommandHandler::class)) {
            return null;
        }

        $parameters = $function->getVariants()[0]->getParameters();

        if ($parameters === []) {
            return null;
        }

        return self::resultOf($parameters[0]->getType());
    }

    /**
     * The public result of a command type: its Command<TResult>; none when the type is no command.
     */
    public static function resultOf(Type $type): Type|null
    {
        if (! new ObjectType(Command::class)->isSuperTypeOf($type)->yes()) {
            return null;
        }

        return $type->getTemplateType(Command::class, 'TResult');
    }

    /**
     * Whether the type may be one of the protocol parts.
     */
    public static function canBeProtocolPiece(Type $type): bool
    {
        return self::canBeAny($type, self::PROTOCOL_PIECES);
    }

    /**
     * Whether the type is surely a part a yield answers with null.
     */
    public static function repliesNull(Type $type): bool
    {
        foreach (self::NULL_REPLY_PIECES as $class) {
            if (new ObjectType($class)->isSuperTypeOf($type)->yes()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<class-string>  $classes
     */
    private static function canBeAny(Type $type, array $classes): bool
    {
        foreach ($classes as $class) {
            if (! new ObjectType($class)->isSuperTypeOf($type)->no()) {
                return true;
            }
        }

        return false;
    }
}
