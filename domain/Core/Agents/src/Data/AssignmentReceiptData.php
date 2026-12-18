<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;

/**
 * The receipt of a request for a subagent: the subject it was asked in and the digests that recognise it again.
 */
final class AssignmentReceiptData extends JournalData
{
    /**
     * @param  string  $subject  what the parent was working on when it asked, such as inbox:<id>
     * @param  string  $requestDigest  the digest of the subject and the key, or the inputs when no key was given
     * @param  string  $inputDigest  the digest of the target, name, work and mode, so one key names one brief
     */
    public function __construct(
        public readonly string $subject,
        public readonly string $requestDigest,
        public readonly string $inputDigest,
    ) {}

    /**
     * Whether the request names the work of the given input digest.
     */
    public function isForInput(string $inputDigest): bool
    {
        return hash_equals($inputDigest, $this->inputDigest);
    }
}
