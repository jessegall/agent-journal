<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Illuminate\Routing\UrlGenerator;
use Inertia\ResponseFactory;
use Symfony\Component\HttpFoundation\Response;

/**
 * The page a visitor of a new server gets without the code of the address the installer printed.
 */
final readonly class SetupLockedResponder
{
    /**
     * The component.
     */
    private const string COMPONENT = 'errors/NotFound';

    public function __construct(private ResponseFactory $inertia, private UrlGenerator $urls) {}

    /**
     * Says where the right address is found.
     */
    public function __invoke(Request $request): Response
    {
        $props = [
            'title' => __('core.responses.setup_locked_responder.title'),
            'text' => __('core.responses.setup_locked_responder.text'),
            'homeLabel' => __('core.responses.setup_locked_responder.home_label'),
            'homeUrl' => $this->urls->route('setup', absolute: false),
        ];

        return $this->inertia->render(self::COMPONENT, $props)
            ->toResponse($request)
            ->setStatusCode(Response::HTTP_FORBIDDEN);
    }
}
