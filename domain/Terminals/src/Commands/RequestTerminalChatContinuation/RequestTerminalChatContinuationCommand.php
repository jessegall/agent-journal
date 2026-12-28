<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RequestTerminalChatContinuation;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Dto\IssuedContinuation;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;
use Domain\Terminals\Support\TerminalSecret;
use Illuminate\Support\Str;
use SensitiveParameterValue;

/**
 * Requests to take up an offline terminal chat from a terminal, which waits for the chat's owner to allow it.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RequestTerminalChatContinuationCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public RequestTerminalChatContinuationData $data,
    ) {}

    /**
     * Issues a continuation whose command contains only the digest of the terminal's secret.
     */
    public static function issue(string $terminalChatId, string $machine, bool $isAllowed): IssuedContinuation
    {
        $code = Str::upper(Str::random(6));
        $secret = TerminalSecret::issue();
        $digest = TerminalSecret::digestOf($secret);
        $data = RequestTerminalChatContinuationData::new($code, $digest, $machine, $isAllowed);
        $command = new self($terminalChatId, $data);

        return new IssuedContinuation($command, new SensitiveParameterValue($secret));
    }
}
