<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Bus\Pipelines\Support\Step;
use App\Deprecated\Processes\Grammar\ListItemReading;
use App\Deprecated\Processes\Grammar\ListRead;
use App\Deprecated\Processes\Grammar\Pipes\AttachListItem;
use App\Deprecated\Processes\Grammar\Pipes\CollectListItem;
use App\Deprecated\Processes\Grammar\Pipes\CompleteList;
use App\Deprecated\Processes\Grammar\Pipes\ParseListItem;
use App\Deprecated\Processes\Grammar\Pipes\SkipListSeparator;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedList;

/**
 * list := and_or ((; | & | newline) and_or)*, up to the closing token of a subshell or group, or the end.
 *
 * @implements PipelineDefinition<UnparsedList, ListRead>
 *
 * @deprecated
 */
final readonly class ReadListPipeline implements PipelineDefinition
{
    public string $input = UnparsedList::class;

    public string $output = ListRead::class;

    public function pipes(): array
    {
        return [
            CollectListItem::class,
            SkipListSeparator::class,
            Step::repeated(
                [ParseListItem::class, AttachListItem::class, SkipListSeparator::class],
                while: fn (ListItemReading $listCursor) => ! $listCursor->toParse->isAtItsEnd()
            ),
            CompleteList::class,
        ];
    }
}
