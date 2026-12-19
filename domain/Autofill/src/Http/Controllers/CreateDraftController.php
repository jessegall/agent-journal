<?php

declare(strict_types=1);

namespace Domain\Autofill\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Layouts\Resolvers\DialogDraftResolver;
use Domain\Autofill\Commands\CreateDraft\CreateDraftCommand;
use Domain\Autofill\Http\Requests\CreateDraftRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Uri;

/**
 * Hands a creation dialog's sentence to the actor's drafter and goes back to the page, whose dialog fills as the draft
 * does.
 */
final readonly class CreateDraftController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
        private UrlGenerator $urls,
    ) {}

    /**
     * Creates the draft and goes back to the page with the draft in its address.
     */
    public function __invoke(CreateDraftRequest $request): RedirectResponse
    {
        $draft = $this->commands->dispatch(new CreateDraftCommand($request->draft()));

        $address = Uri::of($this->urls->previous())->withQuery([DialogDraftResolver::DRAFT => $draft->id]);

        return $this->redirect->to($address->value());
    }
}
