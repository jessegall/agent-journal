<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Resolvers;

use App\Records\Dtos\Support\RecordNumberSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use PhpOption\Option;

/**
 * The task of this number; none when no task has it.
 *
 * @extends AbstractResolver<Option<Task>>
 */
final class NumberedTaskResolver extends AbstractResolver
{
    /**
     * @param  TaskResolver<Option<Task>>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly TaskResolver $task,

        // ----------[ Dependencies ]----------

        private readonly RecordNumberSelection $page,

    ) {}

    /**
     * The resolver of the task of this number.
     */
    public static function withNumber(int $number): self
    {
        $selection = new RecordNumberSelection($number);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<Task>
     */
    protected function resolveValue(): Option
    {
        return $this->task->numberedInJournal($this->page->number)->resolve();
    }
}
