<?php

declare(strict_types=1);

namespace Domain\Questions\Support\States\StartPayloads;

use App\States\Contracts\StartPayload;

/**
 * The answered question its asker has still to read.
 *
 * @deprecated
 */
final readonly class QuestionAnswerStart implements StartPayload
{
    public function __construct(public string $questionId) {}
}
