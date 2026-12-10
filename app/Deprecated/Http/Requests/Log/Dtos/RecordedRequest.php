<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log\Dtos;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Http\Requests\Log\Data\RequestHeaderData;
use App\Deprecated\Http\Requests\Log\Dtos\Support\RequestLogLine;
use App\Deprecated\Http\Requests\Log\RequestMask;
use App\Deprecated\Shell\Attributes\DecodesAnyJson;
use App\Deprecated\Support\Reads\Dtos\ReadCount;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Spatie\LaravelData\Dto;
use Symfony\Component\HttpFoundation\Response;
use App\Deprecated\Http\Requests\Log\Dtos\CutText;

/**
 * One served request as the request log keeps it: what came in and went out with every secret masked, each body cut
 * to the limit, how long it took, what it read and who asked.
 *
 * @deprecated
 */
final class RecordedRequest extends Dto
{
    /**
     * @param  list<RequestHeaderData>  $requestHeaders
     */
    public function __construct(
        public readonly RequestLogLine $line,
        public readonly ReadCount $reads,
        public readonly ActorReference|null $actor,
        public readonly array $requestHeaders,
        public readonly CutText|null $requestBody = null,
        public readonly string|null $responseContentType = null,
        public readonly CutText|null $responseBody = null,
    ) {}

    public static function of(
        Request $request,
        Response $response,
        int $durationMs,
        ReadCount $reads,
        ActorReference|null $actor,
        RequestMask $mask,
        int $bodyLimit,
    ): self {
        $contentType = $response->headers->get('Content-Type');

        $path = $mask->path('/'.ltrim($request->path(), '/'));
        $routeName = self::routeNameOf($request);
        $requestHeaders = $mask->headers($request->headers->all());
        $requestBody = self::requestBodyOf($request, $mask, $bodyLimit);
        $responseBody = self::responseBodyOf($response, $contentType, $mask, $bodyLimit);

        return new self(
            new RequestLogLine($request->method(), $path, $routeName, $response->getStatusCode(), $durationMs),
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

        if (! self::isRoute($route)) {
            return null;
        }

        return $route->getName();
    }

    private static function requestBodyOf(Request $request, RequestMask $mask, int $limit): CutText|null
    {
        $fields = $request->isJson() ? $request->json()->all() : $request->request->all();

        if (! self::hasFields($fields)) {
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
        if (self::hasNoJsonContentType($contentType)) {
            return null;
        }

        $decoded = json_decode((string) $response->getContent(), true);

        if (! self::isDecodedArray($decoded)) {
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

    /** @phpstan-assert-if-true Route $route */
    private static function isRoute(mixed $route): bool
    {
        return $route instanceof Route;
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $decoded */
    private static function isDecodedArray(mixed $decoded): bool
    {
        return is_array($decoded);
    }

    /** @phpstan-assert-if-true !array{} $fields */
    private static function hasFields(mixed $fields): bool
    {
        return $fields !== [];
    }

    /** @phpstan-assert-if-false !=null $contentType */
    private static function hasNoJsonContentType(string|null $contentType = null): bool
    {
        return $contentType === null || ! str_contains($contentType, 'json');
    }
}
