<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Drivers\Contracts\DisposableAgent;
use App\Engine\Drivers\Exceptions\DisposableAgentRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * Stands in for the disposable agent that chooses a line, and keeps what it was given.
 */
final class MockNavigator implements DisposableAgent
{
    /**
     * @var list<string>
     */
    public array $prompts = [];

    /**
     * The users whose accounts it was asked on.
     *
     * @var list<string>
     */
    public array $userIds = [];

    /**
     * @param  Option<int>  $line  what it answers; none when no account may be used
     */
    public function __construct(private readonly Option $line) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ask(
        string $prompt,
        string $reply,
        Option $requestKey = new None(),
        Option $userId = new None(),
    ): Option {
        $this->prompts[] = $prompt;
        $this->userIds = [...$this->userIds, ...$userId];

        $line = $this->line->getOrThrow(DisposableAgentRefused::noAccount());

        return $reply::ofValues(['line' => $line]);
    }
}
