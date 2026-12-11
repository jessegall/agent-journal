<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos;

use PhpOption\Option;

/**
 * What a new chat is: its name, the account, model and effort its agent runs on, and the project it works in.
 */
final readonly class NewChatChoices
{
    /**
     * @param  Option<string>  $projectId  the project the agent works in; none for a chat without one
     */
    public function __construct(
        public string $label,
        public string $accountId,
        public string $model,
        public string $effort,
        public Option $projectId,
    ) {}
}
