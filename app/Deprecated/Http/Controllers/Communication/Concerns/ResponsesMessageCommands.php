<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Communication\Concerns;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\MessageCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Http\JsonResponse;

/**
 * Runs a message command on the bus and answers in JSON: with the id of the message it made, with the id of the
 * message it acted on, or with what it returned.
 *
 * @deprecated
 */
trait ResponsesMessageCommands
{
    /**
     * @param  Command<RecordIdentity>  $command
     */
    private function respondWithNewMessage(CommandBus $commands, Command $command): JsonResponse
    {
        $message = $commands->run($command)->get();

        return new JsonResponse(['messageId' => $message->id]);
    }

    /**
     * @param  MessageCommand<mixed>  $command
     */
    private function respondWithActedMessage(CommandBus $commands, MessageCommand $command): JsonResponse
    {
        $commands->run($command);

        return new JsonResponse(['messageId' => $command->messageId]);
    }

    /**
     * @param  Command<mixed>  $command
     */
    private function respondWithResult(CommandBus $commands, Command $command): JsonResponse
    {
        return new JsonResponse($commands->run($command));
    }
}
