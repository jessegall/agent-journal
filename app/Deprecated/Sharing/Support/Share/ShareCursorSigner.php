<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Share;

use App\Deprecated\Sharing\Data\ShareCursorData;
use App\Deprecated\Sharing\Exceptions\ShareReadRefused;
use Illuminate\Container\Attributes\Config;
use JsonException;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;
use App\Deprecated\Sharing\Support\Share\ShareCursor;
use App\Deprecated\Sharing\Support\Share\ShareLocation;

/**
 * Writes page cursors as signed text with the application key and reads them back only for the share, scope
 * version, path, relation and order they were made for.
 *
 * @deprecated
 */
final readonly class ShareCursorSigner
{
    public function __construct(
        #[Config('app.key')]
        private string $key,
    ) {}

    public function write(ShareCursor $cursor): string
    {
        $encodedCursor = self::encode(ShareCursorData::from($cursor)->toJson(JSON_THROW_ON_ERROR));

        return $encodedCursor.'.'.$this->signatureOf($encodedCursor);
    }

    /**
     * The cursor in the text, refused when its signature fails or it belongs to another share, scope, path,
     * relation or order than the one expected.
     *
     * @throws ShareReadRefused
     */
    public function read(string $text, ShareLocation $expected): ShareCursor
    {
        [$encodedCursor, $signature] = explode('.', $text, 2) + [1 => ''];

        if (! $this->hasValidSignature($encodedCursor, $signature)) {
            throw ShareReadRefused::staleCursor();
        }

        $cursor = $this->decodedCursor($encodedCursor);

        if ($cursor->belongsTo($expected)) {
            return $cursor;
        }

        throw ShareReadRefused::staleCursor();
    }

    private function signatureOf(string $encodedCursor): string
    {
        return self::encode(hash_hmac('sha256', $encodedCursor, $this->key, true));
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'), true);
    }

    private function decodedCursor(string $encodedCursor): ShareCursor
    {
        try {
            return ShareCursorData::from(
                json_decode(self::decode($encodedCursor), true, 3, JSON_THROW_ON_ERROR),
            )->cursor();
        } catch (JsonException|CannotCreateData|TypeError $cause) {
            throw ShareReadRefused::staleCursor(previous: $cause);
        }
    }

    private function hasValidSignature(string $encodedCursor, string $signature): bool
    {
        return (bool) (hash_equals($this->signatureOf($encodedCursor), $signature));
    }
}
