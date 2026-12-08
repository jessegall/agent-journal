<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Tasks\Models\Task;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The tasks of these ids that exist, by id.
 *
 * @extends AbstractResolver<array<string, Task>>
 */
#[Scoped]
final class ExistingTaskResolver extends AbstractResolver
{
    /**
     * @param  TaskResolver<Collection<int, Task>>  $tasks
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids')]
        private readonly TaskResolver $tasks,

    ) {}

    /**
     * The resolver of the tasks among these ids.
     *
     * @param  list<string>  $ids
     */
    public static function among(array $ids): self
    {
        $selection = new RecordIdSelection($ids);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return array<string, Task>
     */
    protected function resolveValue(): array
    {
        return $this->tasks->resolve()->keyBy('id')->all();
    }
}
