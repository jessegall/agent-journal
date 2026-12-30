<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Domains\PageMemory;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\PageAccountRelation;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(PageAccountRelation::class)]
final class PageAccountRelationTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    public function test_a_page_reads_the_account_of_its_agents_once_and_work_outside_a_page_each_time(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Reader');
        $agentId = $this->agentOn($accountId)->id;
        $read = static fn (): string => Agent::query()->whereKey($agentId)->get()->sole()->account->id;

        $onPage = fn (): mixed => $this->app->make(PageMemory::class)->during(static fn (): array => [
            $read(),
            $read(),
        ]);

        $this->assertSame([$accountId, $accountId], $onPage());
        $this->assertCount(1, $this->queriesOn('accounts', $onPage));
        $this->assertCount(2, $this->queriesOn('accounts', static fn (): array => [$read(), $read()]));
    }
}
