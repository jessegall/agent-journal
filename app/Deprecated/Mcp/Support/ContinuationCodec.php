<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

use App\Agents\AgentContext;
use App\Deprecated\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Deprecated\Mcp\Data\ContinuationPayload;
use App\Deprecated\Mcp\Data\NextAction;
use App\Deprecated\Mcp\Exceptions\ContinuationInvalid;
use App\Deprecated\Mcp\Exceptions\ContinuationStale;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\Encrypter;
use App\Deprecated\Mcp\Support\McpReadContinuation;

/**
 * Issues and opens the opaque continuation cursors of the calling session: a payload signed with HMAC-SHA256 over the
 * application key, bound to the agent and session and valid for 30 minutes.
 *
 * @deprecated
 */
final readonly class ContinuationCodec implements ContinuationCodecContract
{
    public const int LIFETIME_MINUTES = 30;

    private const string PURPOSE = 'journal-mcp-continuation';

    public function __construct(private AgentContext $agent, private Encrypter $encrypter) {}

    public function issue(McpReadContinuation $continuation): string
    {
        $bytes = ContinuationPayload::from([
            'agent' => $this->agent->agentId,
            'session' => $this->agent->sessionId,
            'expires' => CarbonImmutable::now()->addMinutes(self::LIFETIME_MINUTES)->getTimestamp(),
            'tool' => $continuation->tool,
            'selector' => $continuation->selector,
            'filters' => $continuation->filters,
            'offset' => $continuation->offset,
            'character_offset' => $continuation->characterOffset,
            'revision' => $continuation->revision,
            'retained_page' => $continuation->retainedPageId,
        ])->toJson(JSON_THROW_ON_ERROR);

        $encodedCursor = self::encode($bytes);

        return $encodedCursor.'.'.$this->signatureOf($encodedCursor);
    }

    public function link(McpReadContinuation $position, string $selectorName): NextAction
    {
        return new NextAction($position->tool, [
            $selectorName => $position->selector,
            'continuation' => $this->issue($position),
        ]);
    }

    /**
     * The continuation of a cursor issued to this session for this tool and selector.
     *
     * @throws ContinuationInvalid
     * @throws ContinuationStale
     */
    public function open(string $cursor, string $tool, string $selector): McpReadContinuation
    {
        $encoded = $this->verifiedCursor($cursor);

        $fields = $this->fieldsOf($encoded);

        $this->assertCursorMatchesRead($fields, $tool, $selector);

        if ($this->hasExpired($fields)) {
            throw ContinuationStale::expired();
        }

        return $fields->continuation();
    }

    /**
     * The fields of a payload whose signature matched, so the journal wrote them itself.
     */
    private function fieldsOf(string $encodedCursor): ContinuationPayload
    {
        return ContinuationPayload::from(json_decode(self::decode($encodedCursor), true, 16, JSON_THROW_ON_ERROR));
    }

    private function signatureOf(string $encodedCursor): string
    {
        $bytes = hash_hmac('sha256', self::PURPOSE."\n".$encodedCursor, $this->encrypter->getKey(), true);

        return self::encode($bytes);
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'), true);
    }

    private function verifiedCursor(string $cursor): string
    {
        $pieces = explode('.', $cursor);

        if ($this->hasMalformedToken($pieces)) {
            throw ContinuationInvalid::unreadable();
        }

        if (! $this->hasValidSignature($pieces)) {
            throw ContinuationInvalid::changed();
        }

        return $pieces[0];
    }

    private function assertCursorMatchesRead(ContinuationPayload $fields, string $tool, string $selector): void
    {
        if ($this->belongsToAnotherSession($fields)) {
            throw ContinuationInvalid::foreign();
        }

        if ($this->hasDifferentToolOrSelector($fields, $tool, $selector)) {
            throw ContinuationInvalid::otherRead($tool, $selector);
        }
    }

    /** @param  array<array-key, mixed>  $pieces */
    private function hasMalformedToken(array $pieces): bool
    {
        return count($pieces) !== 2;
    }

    private function hasExpired(ContinuationPayload $fields): bool
    {
        return $fields->expires < CarbonImmutable::now()->getTimestamp();
    }

    /** @param  array<array-key, mixed>  $pieces */
    private function hasValidSignature(array $pieces): bool
    {
        return (bool) (hash_equals($this->signatureOf($pieces[0]), $pieces[1]));
    }

    private function belongsToAnotherSession(ContinuationPayload $fields): bool
    {
        return $fields->agent !== $this->agent->agentId || $fields->session !== $this->agent->sessionId;
    }

    private function hasDifferentToolOrSelector(
        ContinuationPayload $fields,
        string $tool,
        string $selector,
    ): bool {
        return $fields->tool !== $tool || $fields->selector !== $selector;
    }
}
