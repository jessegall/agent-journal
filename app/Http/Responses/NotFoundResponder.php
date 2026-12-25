<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Http\Exceptions\RecordHidden;
use App\Http\Requests\NotFoundRequest;
use App\Http\Screens\PageAboveReader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Routing\UrlGenerator;
use Inertia\ResponseFactory;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The page shown for an address the journal has no page for, or for a record that does not exist, with a way home.
 */
final readonly class NotFoundResponder
{
    private const string COMPONENT = 'errors/NotFound';

    public function __construct(
        private ResponseFactory $inertia,
        private UrlGenerator $urls,
        private PageAboveReader $pages,
    ) {}

    /**
     * Shows that the address has no page.
     */
    public function __invoke(NotFoundRequest $request): Response
    {
        return $this->forMissingPage($request);
    }

    /**
     * The not-found page for what a request did not find; none for a program, which keeps the plain answer.
     *
     * @param  NotFoundHttpException  $notFound
     * @param  Request  $request
     * @return Option<Response>
     */
    public function responseTo(NotFoundHttpException $notFound, Request $request): Option
    {
        if ($request->expectsJson()) {
            return new None();
        }

        $missing = $notFound->getPrevious();

        if ($notFound instanceof RecordHidden) {
            return new Some($this->forMissingPage($request));
        }

        if ($missing instanceof ModelNotFoundException) {
            return new Some($this->forMissingRecord($request, $missing));
        }

        return Option::when(self::isPageVisit($request), fn (): Response => $this->forMissingPage($request));
    }

    /**
     * Whether somebody who signed in opens a whole page, not a file on it or a part of it.
     */
    private static function isPageVisit(Request $request): bool
    {
        return $request->isMethod(Request::METHOD_GET)
            && Option::fromValue($request->user())->isDefined()
            && str_contains((string) $request->header('Accept'), 'text/html')
            && ! $request->hasHeader(Header::PARTIAL_COMPONENT);
    }

    /**
     * Shows the missing page for an unmatched address or a hidden record.
     */
    public function forMissingPage(Request $request): Response
    {
        return $this->render($request, __('core.responses.not_found_responder.page_text'));
    }

    /**
     * Shows that the record the address names does not exist.
     *
     * @param  Request  $request
     * @param  ModelNotFoundException<Model>  $missing
     * @return Response
     */
    public function forMissingRecord(Request $request, ModelNotFoundException $missing): Response
    {
        return $this->render($request, RecordMissing::of($missing->getModel())->getMessage());
    }

    /**
     * The not-found page with its text, answered with the not-found status and the list above it.
     */
    private function render(Request $request, string $text): Response
    {
        $homeUrl = $this->urls->route('home', absolute: false);

        $props = [
            'title' => __('core.responses.not_found_responder.title'),
            'text' => $text,
            'homeLabel' => __('core.responses.not_found_responder.home_label'),
            'homeUrl' => $homeUrl,
        ];

        $response = $this->inertia->render(self::COMPONENT, $props)
            ->toResponse($request)
            ->setStatusCode(Response::HTTP_NOT_FOUND);

        return $this->pages->withListAbove($response, $request);
    }
}
