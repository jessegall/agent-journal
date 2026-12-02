<?php

declare(strict_types=1);

namespace App\Requests\Values;

use App\Attributes\Rules\DecodesAnyJson;
use App\Reads\Values\ReadCounts;
use App\Requests\Data\RequestHeaderData;
use App\Requests\RequestMask;
use App\Support\ActorReference;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * One served request as the request log keeps it: what came in and went out with every secret masked, each body cut
 * to the limit, how long it took, what it read and who asked.
 */
final readonly class RecordedRequest
{
    /**
     * @param  list<RequestHeaderData>  $requestHeaders
     */
    public function __construct(
        public string $method,
        public string $path,
        public string|null $routeName,
        public int $status,
        public int $durationMs,
        public ReadCounts $reads,
        public ActorReference|null $actor,
        public array $requestHeaders,
        public CutText|null $requestBody,
        public string|null $responseContentType,
        public CutText|null $responseBody,
    ) {}

    public static function of(
        Request $request,
        Response $response,
        int $durationMs,
        ReadCounts $reads,
        ActorReference|null $actor,
        RequestMask $mask,
        int $bodyLimit,
    ): self {
        $contentType = $response->headers->get('Content-Type');

        return new self(
            $request->method(),
            $mask->path('/'.ltrim($request->path(), '/')),
            self::routeNameOf($request),
            $response->getStatusCode(),
            $durationMs,
            $reads,
            $actor,
            $mask->headers($request->headers->all()),
            self::requestBodyOf($request, $mask, $bodyLimit),
            $contentType,
            self::responseBodyOf($response, $contentType, $mask, $bodyLimit),
        );
    }

    private static function routeNameOf(Request $request): string|null
    {
        $route = $request->route();

        if (! $route instanceof Route) {
            return null;
        }

        return $route->getName();
    }

    private static function requestBodyOf(Request $request, RequestMask $mask, int $limit): CutText|null
    {
        $fields = $request->isJson() ? $request->json()->all() : $request->request->all();

        if ($fields === []) {
            return null;
        }

        return self::maskedBody($fields, $mask, $limit);
    }

    /**
     * Only a JSON answer is kept, masked by its field names; a page or a file is not. The answer's JSON may have any
     * shape, as it is whatever the route answered.
     */
    #[DecodesAnyJson]
    private static function responseBodyOf(
        Response $response,
        string|null $contentType,
        RequestMask $mask,
        int $limit,
    ): CutText|null {
        if ($contentType === null || ! str_contains($contentType, 'json')) {
            return null;
        }

        $decoded = json_decode((string) $response->getContent(), true);

        if (! is_array($decoded)) {
            return null;
        }

        return self::maskedBody($decoded, $mask, $limit);
    }

    /**
     * The fields as JSON with their secrets masked, cut to the limit.
     *
     * @param  array<array-key, mixed>  $fields
     */
    private static function maskedBody(array $fields, RequestMask $mask, int $limit): CutText
    {
        $flags = JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;
        $json = json_encode($mask->fields($fields), $flags);

        return CutText::of($json, $limit);
    }
}
