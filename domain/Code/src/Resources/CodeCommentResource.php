<?php

declare(strict_types=1);

namespace Domain\Code\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A comment or a question on lines of a file.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class CodeCommentResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  string  $actorId
     * @param  string  $path
     * @param  int  $firstLine
     * @param  string  $code
     * @param  Option<string>  $quote
     * @param  Option<string>  $quoteBefore
     * @param  Option<string>  $quoteAfter
     * @param  Option<int>  $quoteStart
     * @param  bool  $isQuestion
     * @param  bool  $isResolved
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly string $inboxId,
        public readonly string $messageId,
        public readonly string $actorId,
        public readonly string $path,
        public readonly int $firstLine,
        public readonly string $code,
        public readonly Option $quote,
        public readonly Option $quoteBefore,
        public readonly Option $quoteAfter,
        public readonly Option $quoteStart,
        public readonly bool $isQuestion,
        public readonly bool $isResolved,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
