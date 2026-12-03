<?php

declare(strict_types=1);

namespace App\Messages\Commands\RequestMessageAttention;

use App\Actors\AttentionOrigin;
use App\Actors\Contracts\ActorAttention;
use App\Bus\Contracts\CommandHandler;

/**
 * Requests the reader's attention after the message reaches its stack.
 */
final readonly class RequestMessageAttentionHandler implements CommandHandler
{
    public function __construct(private ActorAttention $attention) {}

    public function handle(RequestMessageAttentionCommand $command): void
    {
        $this->attention->request($command->agent, AttentionOrigin::message($command->messageId));
    }
}
