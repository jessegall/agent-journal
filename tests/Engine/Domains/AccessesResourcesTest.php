<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Exceptions\InvalidSelection;
use Domain\Tasks\Contracts\TasksApi;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Fixtures\ForeignFilters\EveryTaskOfMine;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AccessesResources::class)]
final class AccessesResourcesTest extends EngineTestCase
{
    #[TestWith(['findMany'])]
    #[TestWith(['findFirst'])]
    #[TestWith(['exists'])]
    public function test_an_api_takes_the_filters_of_its_own_domain_alone(string $find): void
    {
        $this->expectException(InvalidSelection::class);

        $this->domain(TasksApi::class)->{$find}(EveryTaskOfMine::all());
    }
}
