<?php

declare(strict_types=1);

namespace App\Http\Requests\Log\Dtos;

use App\Actors\ActorReference;
use App\Http\Requests\Log\Data\RequestHeaderData;
use App\Http\Requests\Log\RequestMask;
use App\Shell\Attributes\DecodesAnyJson;
use App\Support\Reads\Dtos\ReadCounts;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Spatie\LaravelData\Dto;
use Symfony\Component\HttpFoundation\Response;

/**
 * One served request as the request log keeps it: what came in and went out with every secret masked, each body cut
 * to the limit, how long it took, what it read and who asked.
 */
final class RecordedRequest extends Dto
{
    /**
     * @param  list<RequestHeaderData>  $requestHeaders
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly string|null $routeName,
        public readonly int $status,
        public readonly int $durationMs,
        public readonly ReadCounts $reads,
        public readonly ActorReference|null $actor,
        public readonly array $requestHeaders,
        public readonly CutText|null $requestBody,
        public readonly string|null $responseContentType,
        public readonly CutText|null $responseBody,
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

        $method = $request->method();
        $path = $mask->path('/'.ltrim($request->path(), '/'));
        $routeName = self::routeNameOf($request);
        $status = $response->getStatusCode();
        $requestHeaders = $mask->headers($request->headers->all());
        $requestBody = self::requestBodyOf($request, $mask, $bodyLimit);
        $responseBody = self::responseBodyOf($response, $contentType, $mask, $bodyLimit);

        return new self(
            $method,
            $path,
            $routeName,
            $status,
            $durationMs,
            $reads,
            $actor,
            $requestHeaders,
            $requestBody,
            $contentType,
            $responseBody,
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
