<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Str;
use Inertia\ResponseFactory;
use Symfony\Component\HttpFoundation\Response;

/**
 * The page shown for an address the journal has no page for, or for a record that does not exist, with a way home.
 */
final readonly class NotFoundResponder
{
    private const string COMPONENT = 'errors/NotFound';

    private const string TITLE = 'Not found';

    private const string PAGE_TEXT = 'There is no page here. Its part of the journal may be switched off.';

    private const string HOME_LABEL = 'Go to the home page';

    public function __construct(private ResponseFactory $inertia, private UrlGenerator $urls) {}

    /**
     * Shows that the address has no page.
     */
    public function __invoke(Request $request): Response
    {
        return $this->render($request, self::PAGE_TEXT);
    }

    /**
     * Shows that the record the address names does not exist.
     *
     * @param  ModelNotFoundException<Model>  $missing
     * @return Response
     */
    public function forMissingRecord(Request $request, ModelNotFoundException $missing): Response
    {
        $record = Str::of(class_basename($missing->getModel()))->snake(' ')->toString();

        return $this->render($request, "This {$record} does not exist, or it was deleted.");
    }

    /**
     * The not-found page with its text, answered with the not-found status.
     */
    private function render(Request $request, string $text): Response
    {
        $homeUrl = $this->urls->route('home', absolute: false);

        $props = [
            'title' => self::TITLE,
            'text' => $text,
            'homeLabel' => self::HOME_LABEL,
            'homeUrl' => $homeUrl,
        ];

        return $this->inertia->render(self::COMPONENT, $props)
            ->toResponse($request)
            ->setStatusCode(Response::HTTP_NOT_FOUND);
    }
}
