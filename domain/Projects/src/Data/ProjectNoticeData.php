<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use App\Http\Enums\StateTone;
use Closure;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A notice at the top of a project's page: what is wrong or under way, what it means, the line to run somewhere when
 * that helps, and the actions that end it.
 */
#[TypeScript]
final class ProjectNoticeData extends JournalData
{
    /**
     * @param  StateTone  $tone
     * @param  string  $title
     * @param  string  $text
     * @param  string|Optional  $command
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        public readonly StateTone $tone,
        public readonly string $title,
        public readonly string $text,
        public readonly string|Optional $command = new Optional(),
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions = [],
    ) {}

    /**
     * The notice with only the actions that are offered.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return self
     */
    public function offering(Closure $isOffered): self
    {
        return clone ($this, ['actions' => array_values(array_filter($this->actions, $isOffered))]);
    }
}
