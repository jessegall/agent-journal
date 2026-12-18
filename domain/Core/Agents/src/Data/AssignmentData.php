<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Inboxes\Data\CreateMessageData;

/**
 * A request for a subagent: its receipt, and the brief that becomes the first message of its conversation.
 */
final class AssignmentData extends JournalData
{
    public function __construct(
        public readonly AssignmentReceiptData $receipt,
        public readonly CreateMessageData $message,
    ) {}

    /**
     * The request the parent's run made: the same inputs, or the same key, in the same subject recognise it again.
     *
     * @param  RunOrigin  $origin
     * @param  string  $target  the profile the subagent runs on
     * @param  string  $name
     * @param  string  $work
     * @param  string  $mode
     * @param  Option<string>  $key  the key the parent gave so a retry finds its first answer
     * @return self
     */
    public static function forRequest(
        RunOrigin $origin,
        string $target,
        string $name,
        string $work,
        string $mode,
        Option $key,
    ): self {
        $inputs = json_encode([$target, $name, $work, $mode], JSON_THROW_ON_ERROR);
        $inputDigest = hash('sha256', $inputs);

        $token = $key->map(static fn (string $text): array => [
            'key',
            $text,
        ])->getOrElse(['inputs', $inputDigest]);

        $scope = json_encode([$origin->subject, $token], JSON_THROW_ON_ERROR);

        $receipt = [
            'subject' => $origin->subject,
            'requestDigest' => hash('sha256', $scope),
            'inputDigest' => $inputDigest,
        ];

        return self::from(['receipt' => $receipt, 'message' => ['body' => $work]]);
    }
}
