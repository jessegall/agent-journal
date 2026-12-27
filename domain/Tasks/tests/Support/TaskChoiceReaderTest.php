<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Data\CreateProjectData;
use Domain\Tasks\Support\TaskChoiceReader;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskChoiceReader::class)]
final class TaskChoiceReaderTest extends EngineTestCase
{
    public function test_the_projects_come_in_one_read_the_newest_first_after_none(): void
    {
        $this->actor();

        $first = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));
        $second = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Shop')));
        $choices = $this->app->make(TaskChoiceReader::class);

        DB::enableQueryLog();

        $projects = $choices->projects();

        DB::disableQueryLog();

        $this->assertSame([ProjectRecords::NO_PROJECT, $second->id, $first->id], array_column($projects, 'value'));
        $this->assertCount(1, DB::getQueryLog());
    }
}
