<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;

/**
 * The receipt of a request for a subagent: the subject it was made in and the digests that recognise it again.
 */
final class AssignmentReceiptData extends CommandData
{
    /**
     * @param  string  $subject  what the parent was working on when it asked, such as inbox:<id>
     * @param  string  $requestDigest  the digest that recognises the request when it is made again
     * @param  string  $inputDigest  the digest of what the request asks for, so one key names one piece of work
     */
    public function __construct(
        public readonly string $subject,
        public readonly string $requestDigest,
        public readonly string $inputDigest,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $subject, string $requestDigest, string $inputDigest): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The receipt of the request made in the subject.
     */
    public static function of(string $subject, string $requestDigest, string $inputDigest): self
    {
        return new self($subject, $requestDigest, $inputDigest);
    }

    /**
     * Whether the request names the work of the given input digest.
     */
    public function isForInput(string $inputDigest): bool
    {
        return hash_equals($inputDigest, $this->inputDigest);
    }
}
