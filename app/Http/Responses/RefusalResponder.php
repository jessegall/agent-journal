<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\Option;
use App\Http\Requests\DialogRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Symfony\Component\HttpFoundation;

/**
 * Answers a request whose change was refused: a page gets the refusal under its form field, or as a notice when it is
 * about no field, and a driver gets it as a line of text.
 */
final readonly class RefusalResponder
{
    /**
     * The error a refusal without a field stands under; the frame shows it as a toast.
     */
    private const string NO_FIELD = 'form';

    public function __construct(private Redirector $redirect) {}

    /**
     * The answer to the request.
     */
    public function responseTo(DomainRefusal $refusal, Request $request): HttpFoundation\Response
    {
        if ($this->isFromDriver($request)) {
            return new Response($refusal->messageForAgent(), Response::HTTP_FORBIDDEN, [
                'Content-Type' => 'text/plain',
            ]);
        }

        $field = $refusal->field()->getOrElse(self::NO_FIELD);

        $response = $this->redirect->back()->withErrors([$field => $refusal->getMessage()]);

        foreach (self::dialogReadBy($request) as $dialog) {
            $response->with(DialogRequest::REFUSED, $dialog);
        }

        return $response;
    }

    /**
     * The dialog the request reads. The browser asks for it again on the way back, where it would be refused once more.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    private static function dialogReadBy(Request $request): Option
    {
        return Option::fromValue($request->header(DialogRequest::DIALOG))
            ->filter(static fn (): bool => $request->isMethod(Request::METHOD_GET));
    }

    /**
     * Whether a driver sent the request: it carries a token, or nobody is signed in.
     */
    private function isFromDriver(Request $request): bool
    {
        return $request->bearerToken() !== null || $request->user() === null;
    }
}
