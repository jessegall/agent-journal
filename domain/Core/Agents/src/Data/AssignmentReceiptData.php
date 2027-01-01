<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Optional;

/**
 * The receipt of a request for a child agent: the subject it was made in, the digests that recognise it again and what
 * the child agent was started on.
 */
final class AssignmentReceiptData extends CommandData
{
    /**
     * @param  string  $subject  what the parent was working on when it asked, such as inbox:<id>
     * @param  string  $requestDigest  the digest that recognises the request when it is made again
     * @param  string  $inputDigest  the digest of what the request asks for, so one key names one piece of work
     * @param  string|Optional  $provider  whose agent the child agent was started as
     * @param  string|Optional  $model
     * @param  string|Optional  $effort
     * @param  string|Optional  $workspaceMode  where it was to work, such as in a copy of its own
     * @param  string|Optional  $placement  why it went to the machine it is on
     * @param  string|Optional  $originType  the type of the record the work is about
     * @param  string|Optional  $originId
     * @param  int|Optional  $originHolderRevision  how often the holder of that record had changed
     */
    public function __construct(
        public readonly string $subject,
        public readonly string $requestDigest,
        public readonly string $inputDigest,
        public readonly string|Optional $provider = new Optional(),
        public readonly string|Optional $model = new Optional(),
        public readonly string|Optional $effort = new Optional(),
        public readonly string|Optional $workspaceMode = new Optional(),
        public readonly string|Optional $placement = new Optional(),
        public readonly string|Optional $originType = new Optional(),
        public readonly string|Optional $originId = new Optional(),
        public readonly int|Optional $originHolderRevision = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $subject,
        string $requestDigest,
        string $inputDigest,
        string|Optional $provider = new Optional(),
        string|Optional $model = new Optional(),
        string|Optional $effort = new Optional(),
        string|Optional $workspaceMode = new Optional(),
        string|Optional $placement = new Optional(),
        string|Optional $originType = new Optional(),
        string|Optional $originId = new Optional(),
        int|Optional $originHolderRevision = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
