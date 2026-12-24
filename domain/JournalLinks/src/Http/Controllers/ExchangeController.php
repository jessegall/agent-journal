<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\JournalLinks\Commands\ReceiveExchange\ReceiveExchangeCommand;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Http\ContractRefused;
use Domain\JournalLinks\Http\Requests\JournalLinkExchangeRequest;
use Domain\JournalLinks\Support\LinkFileStore;
use Illuminate\Http\JsonResponse;

/**
 * Takes what the other journal of a link has to say, and answers with what this one has.
 */
final readonly class ExchangeController
{
    public function __construct(private CommandBus $commands, private LinkFileStore $held) {}

    /**
     * Answers one question over the link in the address.
     */
    public function __invoke(JournalLinkExchangeRequest $request, string $link): JsonResponse
    {
        try {
            $data = $request->question();
            $response = $this->commands->dispatch(new ReceiveExchangeCommand($link, $data));
        } catch (JournalLinkRefused $refused) {
            throw ContractRefused::because($refused);
        }

        $this->held->drop($link, $data->changes);

        return new JsonResponse($response);
    }
}
