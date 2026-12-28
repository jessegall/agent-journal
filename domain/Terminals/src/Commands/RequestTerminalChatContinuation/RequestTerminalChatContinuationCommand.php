<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RequestTerminalChatContinuation;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Dto\IssuedContinuation;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;
use Domain\Terminals\Support\TerminalSecret;
use Illuminate\Support\Str;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * Requests to take up an offline terminal chat from a terminal, which waits for the chat's owner to allow it.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RequestTerminalChatContinuationCommand extends TerminalCommand
{
    /**
     * @param  string  $terminalChatId
     * @param  RequestTerminalChatContinuationData  $data
     * @param  Option<string>  $restartDigest
     */
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public RequestTerminalChatContinuationData $data,
        public Option $restartDigest = new None(),
    ) {}

    /**
     * Issues a continuation whose command contains only the digest of the terminal's secret.
     *
     * @param  string  $terminalChatId
     * @param  string  $machine
     * @param  Option<string>  $restartCode
     * @return IssuedContinuation
     */
    public static function issue(
        string $terminalChatId,
        string $machine,
        #[SensitiveParameter] Option $restartCode = new None(),
    ): IssuedContinuation {
        $code = Str::upper(Str::random(6));
        $secret = TerminalSecret::issue();
        $digest = TerminalSecret::digestOf($secret);
        $data = RequestTerminalChatContinuationData::new($code, $digest, $machine);
        $restartDigest = $restartCode->map(TerminalSecret::digestOf(...));
        $command = new self($terminalChatId, $data, $restartDigest);

        return new IssuedContinuation($command, new SensitiveParameterValue($secret));
    }
}
