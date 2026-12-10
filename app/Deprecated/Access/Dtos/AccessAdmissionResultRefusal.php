<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Shell\Enums\AdmissionRefusalCode;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * Why a line was refused, at which node and source text, how to correct it, and the command request that holds the
 * work when one does; nothing of the line started. Secrets in assignments and addresses are never shown.
 *
 * @deprecated
 */
final class AccessAdmissionResultRefusal extends Dto
{
    private const int EXCERPT_LENGTH = 200;

    private function __construct(
        public readonly AdmissionRefusalCode $code,
        public readonly int $node,
        public readonly string $excerpt,
        public readonly AgentText $reason,
        public readonly AgentText $correction,
        #[Ulid]
        public readonly string|null $requestId = null,
        public readonly string|null $next = null,
    ) {}

    public static function of(
        AdmissionRefusalCode $code,
        int $node,
        string $source,
        AgentText $reason,
        AgentText $correction,
    ): self {
        return new self($code, $node, self::redacted($source), $reason, $correction);
    }

    /**
     * This refusal with the command request that now holds the work and its next allowed step.
     *
     * The refusal as an agent reads it: what was refused and why, how to correct it, and the request that holds the
     * work with its next step.
     */
    public function message(): AgentText
    {
        $values = [
            'code' => $this->code->value,
            'reason' => $this->reason,
            'notice' => AgentText::of('core.shell.nothing_started'),
            'correction' => $this->correction,
        ];

        if ($this->requestId === null) {
            return AgentText::of('core.shell.refused', $values);
        }

        $held = [
            ...$values,
            'request' => $this->requestId,
            'next' => $this->next,
        ];

        return AgentText::of('core.shell.refused_held', $held);
    }

    public function heldIn(string $requestId, string $next): self
    {
        return clone ($this, ['requestId' => $requestId, 'next' => $next]);
    }

    private static function redacted(string $source): string
    {
        $text = (string) preg_replace('/\b([A-Za-z_][A-Za-z0-9_]*=)[^\s;&|]+/', '$1***', $source);
        $text = (string) preg_replace('#://[^/\s:@]+:[^/\s@]+@#', '://***@', $text);
        $escaped = addcslashes($text, "\0..\37\177");

        if (self::exceedsExcerptLength($escaped)) {
            return substr($escaped, 0, self::EXCERPT_LENGTH).'...';
        }

        return $escaped;
    }

    private static function exceedsExcerptLength(string $escaped): bool
    {
        return strlen($escaped) > self::EXCERPT_LENGTH;
    }
}
