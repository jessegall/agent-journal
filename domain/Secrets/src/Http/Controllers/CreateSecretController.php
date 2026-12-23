<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Secrets\Commands\CreateSecret\CreateSecretCommand;
use Domain\Secrets\Http\Requests\SecretStoreRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\ResponseFactory;

/**
 * Saves a secret of the signed-in user, from its page or from a message.
 */
final readonly class CreateSecretController
{
    /**
     * What the next page reads the token by.
     */
    private const string SAVED = 'secretToken';

    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responses,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Saves the value under the name and gives the next page its token. Nothing of what was typed comes back.
     */
    public function __invoke(SecretStoreRequest $request): RedirectResponse
    {
        $secret = $this->commands->dispatch(new CreateSecretCommand($request->secret()));

        $this->inertia->flash(self::SAVED, $secret->token());

        return $this->responses->backWithNotice($secret->createdNotice());
    }
}
