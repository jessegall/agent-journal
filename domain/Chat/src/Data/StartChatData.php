<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * A chat an agent starts for its user: the title, what the new agent is to do, and what it runs on.
 */
final class StartChatData extends CommandData
{
    /**
     * @param  string  $title
     * @param  string  $message  the first message, from the agent that starts the chat
     * @param  string|Optional  $model  the model of the new agent; that of the agent that starts the chat when left out
     * @param  string|Optional  $effort
     * @param  string|Optional  $project  the id of the project the new agent works in; none when left out
     * @param  string|Optional  $profile  the id of the profile the new agent works by; none when left out
     * @param  string|Optional  $machine
     * @param  string|Optional  $requestKey  the key under which the same call gives back the first chat
     */
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $title,
        #[Trimmed]
        #[Max(20000)]
        public readonly string $message,
        #[Max(64)]
        public readonly string|Optional $model = new Optional(),
        #[Max(16)]
        public readonly string|Optional $effort = new Optional(),
        public readonly string|Optional $project = new Optional(),
        #[Max(26)]
        public readonly string|Optional $profile = new Optional(),
        #[Trimmed]
        #[Max(60)]
        public readonly string|Optional $machine = new Optional(),
        #[Trimmed]
        #[Max(120)]
        public readonly string|Optional $requestKey = new Optional(),
    ) {}
}
