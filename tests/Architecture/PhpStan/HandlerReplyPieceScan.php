<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Decisions\ContextLine;
use App\States\Decisions\MessageLine;
use App\States\Decisions\StateReplyDecision;
use PHPStan\Analyser\Scope;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/** The command result and protocol values a handler can receive from the bus. */
final class HandlerReplyPieceScan
{
    /**
     * Parts that answer null when yielded: everything a handler gives that is no child command.
     */
    private const array NULL_REPLY_PIECES = [
        Event::class,
        AfterCommit::class,
        AgentState::class,
        StateReplyDecision::class,
        ContextLine::class,
        MessageLine::class,
    ];

    /**
     * The result the command of the handler's handle method declares; none outside such a method.
     */
    public static function declaredResult(Scope $scope): Type|null
    {
        $function = $scope->getFunction();

        if ($function === null || $function->getName() !== 'handle') {
            return null;
        }

        // A return or yield inside a closure answers that closure, not the handler.
        if ($scope->isInAnonymousFunction()) {
            return null;
        }

        $class = $scope->getClassReflection();

        if ($class === null || ! $class->implementsInterface(CommandHandler::class)) {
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
}
