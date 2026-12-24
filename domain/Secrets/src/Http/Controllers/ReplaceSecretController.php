<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Secrets\Commands\ReplaceSecret\ReplaceSecretCommand;
use Domain\Secrets\Http\Requests\SecretReplaceRequest;
use Domain\Secrets\Models\Secret;
use Illuminate\Http\RedirectResponse;

/**
 * Gives a secret of the signed-in user another value.
 */
#[Policy(Secret::class, Authorize::Update)]
final readonly class ReplaceSecretController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responses) {}

    /**
     * Replaces the value. Nothing of what was typed comes back.
     */
    public function __invoke(SecretReplaceRequest $request, string $secret): RedirectResponse
    {
        $this->commands->dispatch(new ReplaceSecretCommand($secret, $request->value()));

        return $this->responses->backWithNotice(__('secrets.actions.replaced'));
    }
}
