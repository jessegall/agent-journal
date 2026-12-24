<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\JournalLinks\Commands\ReceiveExchange\ReceiveExchangeCommand;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Http\ContractRefused;
use Domain\JournalLinks\Http\Requests\JournalLinkExchangeRequest;
use Domain\JournalLinks\Support\HeldFiles;
use Illuminate\Http\JsonResponse;

/**
 * Takes what the other journal of a link has to say, and answers with what this one has.
 */
final readonly class ExchangeController
{
    public function __construct(private CommandBus $commands, private HeldFiles $held) {}

    /**
     * Answers one question over the link in the address.
     */
    public function __invoke(JournalLinkExchangeRequest $request, string $link): JsonResponse
    {
        try {
            $question = $request->question();
            $answer = $this->commands->dispatch(new ReceiveExchangeCommand($link, $question));
        } catch (JournalLinkRefused $refused) {
            throw ContractRefused::because($refused);
        }

        $this->held->drop($link, $question->changes);

        return new JsonResponse($answer);
    }
}
