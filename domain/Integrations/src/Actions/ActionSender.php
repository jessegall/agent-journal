<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\ResponseSizeLimit;
use App\Engine\Options\Option;
use Closure;
use Domain\Integrations\Data\ActionOutputData;
use Domain\Integrations\Data\PreparedRequestData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\ActionMethod;
use Domain\Integrations\Enums\BodyFormat;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\RemoteMcp\RemoteToolCaller;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * Sends the request of an action to the address its owner reviewed, once, and gives back what an agent may read of the
 * answer.
 */
final readonly class ActionSender
{
    /**
     * The most bytes an answer may have.
     */
    private const int BYTE_LIMIT = 1_048_576;

    /**
     * The most seconds a request takes.
     */
    private const int SECONDS_LIMIT = 20;

    /**
     * The types of an answer the journal prefers.
     */
    private const array ACCEPTED_TYPES = ['application/json', 'text/plain;q=0.9', '*/*;q=0.1'];

    public function __construct(
        private PrivateHttpClient $http,
        private SignInReader $signIns,
        private ActionOutputValidator $outputs,
        private RemoteToolCaller $tools,
    ) {}

    /**
     * The service's answer to the request.
     *
     * @param  OfferedAction  $offered
     * @param  KeyPermit  $permit
     * @param  PreparedRequestData  $request
     * @param  Closure(): mixed  $assertStillAllowed  called right before the request leaves
     * @return ActionOutputData
     *
     * @throws ActionRefused
     */
    public function send(
        OfferedAction $offered,
        KeyPermit $permit,
        PreparedRequestData $request,
        Closure $assertStillAllowed,
    ): ActionOutputData {
        $signIn = $this->signIns->signInOf($offered, $permit);

        if ($request->method->is(ActionMethod::Tool)) {
            try {
                $result = $this->tools->call($offered, $request, $signIn, $assertStillAllowed);
            } catch (ActionRefused $refused) {
                $signIn = $this->signInAfter($refused, $offered, $permit);
                $result = $this->tools->call($offered, $request, $signIn, $assertStillAllowed);
            }

            return $this->outputs->validate($result->text, $result->isFailure, $signIn);
        }

        $response = $this->responseOf($offered, $request, $signIn, $assertStillAllowed);

        self::assertUsable($response);

        return $this->outputs->validate($response->body(), $response->failed(), $signIn);
    }

    /**
     * The sign-in renewed once, when the service turned the saved one down; any other refusal stands.
     *
     * @param  ActionRefused  $refused
     * @param  OfferedAction  $offered
     * @param  KeyPermit  $permit
     * @return SavedSignInData
     *
     * @throws ActionRefused
     */
    private function signInAfter(
        ActionRefused $refused,
        OfferedAction $offered,
        KeyPermit $permit,
    ): SavedSignInData {
        if (! $refused->isSignedOut()) {
            throw $refused;
        }

        if ($permit->reference->isEmpty()) {
            throw ActionRefused::signInMissing($refused);
        }

        return $this->signIns->renewedSignInOf($offered, $permit);
    }

    /**
     * The response to the request, with its sign-in.
     *
     * @param  OfferedAction  $offered
     * @param  PreparedRequestData  $request
     * @param  SavedSignInData  $signIn
     * @param  Closure(): mixed  $assertStillAllowed
     * @return Response
     *
     * @throws ActionRefused
     */
    private function responseOf(
        OfferedAction $offered,
        PreparedRequestData $request,
        #[SensitiveParameter] SavedSignInData $signIn,
        Closure $assertStillAllowed,
    ): Response {
        $limit = new ResponseSizeLimit(self::BYTE_LIMIT);

        try {
            $pending = $this->http->toPublicUrl($offered->definition->destination, $limit, self::SECONDS_LIMIT)
                ->withHeaders([
                    ...$request->headers,
                    'Accept' => implode(', ', self::ACCEPTED_TYPES),
                    'Accept-Encoding' => 'identity',
                ])
                ->withOptions(['decode_content' => false]);

            $query = $request->query;

            foreach ($offered->action->signIn as $credential) {
                $value = $signIn->values[$credential->name] ?? throw ActionRefused::signedOut();

                $query = [...$query, ...$credential->queryWith($value)];
                $pending = $pending->withHeaders($credential->headersWith($value));
            }

            $signedRequest = PreparedRequestData::from([
                ...$request->all(),
                'query' => $query,
            ]);

            $assertStillAllowed();

            return $pending->send($request->method->value, $signedRequest->pathWithQuery(), self::bodyOf($request));
        } catch (PublicAddressRefused $failed) {
            throw ActionRefused::notPublic($failed);
        } catch (ConnectionException|TransferException $failed) {
            throw_if($limit->wasExceeded(), ActionRefused::unsafeOutput());

            throw ActionRefused::unreachable($failed);
        }
    }

    /**
     * The body of the request as the HTTP client takes it.
     *
     * @param  PreparedRequestData  $request
     * @return array<string, mixed>
     */
    private static function bodyOf(PreparedRequestData $request): array
    {
        return match ($request->format) {
            BodyFormat::None => [],
            BodyFormat::Json => ['json' => Option::fromValue($request->body, [])->getOrElse((object) [])],
            BodyFormat::Form => ['form_params' => $request->body],
        };
    }

    /**
     * Refuses an answer that says to wait, to sign in again or to look elsewhere, and one that cannot be read.
     *
     * @param  Response  $response
     *
     * @throws ActionRefused
     */
    private static function assertUsable(Response $response): void
    {
        $isUnreadable = $response->redirect() || $response->toPsrResponse()->hasHeader('Content-Encoding');

        throw_if($response->tooManyRequests(), ActionRefused::throttled());
        throw_if($response->unauthorized(), ActionRefused::signedOut());
        throw_if($response->serverError(), ActionRefused::unreachable());
        throw_if($isUnreadable, ActionRefused::unsafeOutput());
    }
}
