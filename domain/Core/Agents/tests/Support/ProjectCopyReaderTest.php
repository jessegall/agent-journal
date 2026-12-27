<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Options\Option;
use Domain\Core\Agents\Support\ProjectCopyReader;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectCopyReader::class)]
final class ProjectCopyReaderTest extends EngineTestCase
{
    #[TestWith(['/home/ada/.copies/ada-builder/project/domain/Plugins', '/home/ada/.copies/ada-builder/project'])]
    #[TestWith(['/home/ada/.copies/ada-builder/project', '/home/ada/.copies/ada-builder/project'])]
    #[TestWith(['/home/ada/.copies/ada-builder', null])]
    #[TestWith(['/home/ada/project', null])]
    public function test_a_folder_lies_in_the_copy_of_its_branch_and_project(string $folder, string|null $copy): void
    {
        $reader = new ProjectCopyReader('.copies');

        $this->assertEquals(Option::fromValue($copy), $reader->copyAround($folder));
    }
}
