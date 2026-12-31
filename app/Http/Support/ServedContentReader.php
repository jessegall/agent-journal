<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Utils\SensitiveTextMasker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderBag;
use Symfony\Component\HttpFoundation\Response;

/**
 * What a request sent and what it was answered, as the request log keeps them: sensitive values masked, and long texts
 * cut.
 */
final class ServedContentReader
{
    /**
     * How many characters of a text are kept.
     */
    private const int TEXT_LIMIT = 20000;

    /**
     * The most bytes of a body that is read at all; a larger one is left out before it is decoded, so it never holds
     * up the worker after the answer.
     */
    private const int READ_BYTES_LIMIT = 100000;

    /**
     * How the values are written as JSON: readable, and with what cannot be written left out.
     */
    private const int JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR;

    /**
     * The values the request sent, as JSON; a file as its name and size.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    public static function bodyOfRequest(Request $request): Option
    {
        $length = (int) $request->header('Content-Length', '0');

        if ($length > self::READ_BYTES_LIMIT && $request->allFiles() === []) {
            return new Some(self::leftOut($length));
        }

        $values = $request->all();

        array_walk_recursive($values, static function (mixed &$value): void {
            if ($value instanceof UploadedFile) {
                $value = self::describedFile($value);
            }
        });

        return self::keptValues($values);
    }

    /**
     * The JSON the request was answered with, without what a page is told once, which may be a link that opens
     * something; none for any other answer, such as a page, a file or a stream.
     *
     * @param  Response  $response
     * @return Option<string>
     */
    public static function bodyOfResponse(Response $response): Option
    {
        if (! $response instanceof JsonResponse) {
            return new None();
        }

        $length = strlen((string) $response->getContent());

        if ($length > self::READ_BYTES_LIMIT) {
            return new Some(self::leftOut($length));
        }

        return self::keptValues(Arr::except((array) $response->getData(true), 'flash'));
    }

    /**
     * The headers, each with its value.
     *
     * @param  HeaderBag  $headers
     * @return Option<string>
     */
    public static function headersOf(HeaderBag $headers): Option
    {
        $values = array_map(implode(', ', ?), $headers->all());

        return self::keptValues($values);
    }

    /**
     * The values as JSON, with the sensitive ones masked; none when there are no values.
     *
     * @param  array<array-key, mixed>  $values
     * @return Option<string>
     */
    private static function keptValues(array $values): Option
    {
        $masked = SensitiveTextMasker::maskValues($values);
        $json = (string) json_encode($masked, self::JSON_FLAGS);

        return Option::when($values !== [], static fn (): string => self::cut($json));
    }

    /**
     * The line kept for a body too large to read.
     */
    private static function leftOut(int $length): string
    {
        return __('core.support.served_content.left_out', ['length' => Number::format($length)]);
    }

    /**
     * The text, and when it is too long to keep, its start with how long it was.
     */
    private static function cut(string $text): string
    {
        $length = Str::length($text);

        if ($length <= self::TEXT_LIMIT) {
            return $text;
        }

        $line = __('core.support.served_content.cut', [
            'kept' => Number::format(self::TEXT_LIMIT),
            'length' => Number::format($length),
        ]);

        return Str::substr($text, 0, self::TEXT_LIMIT).PHP_EOL.PHP_EOL.$line;
    }

    /**
     * The name and the size of an uploaded file; only its name once the journal moved it to its place.
     */
    private static function describedFile(UploadedFile $file): string
    {
        if (! $file->isFile()) {
            return $file->getClientOriginalName();
        }

        $size = Number::fileSize((int) $file->getSize());

        return "{$file->getClientOriginalName()} ({$size})";
    }
}
