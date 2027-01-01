<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Commands\GiveLoan\GiveLoanCommand;
use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Data\GiveLoanData;
use Acme\TestLibrary\Loans\Data\RequestLoanData;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\QueryLimit;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Contracts\Foundation\Application;
use Override;
use Tests\Support\Extensions\SeedsExtensionRecords;

/**
 * A loan of each agent that it has to see returned, so the walk has one to return.
 */
final readonly class LoanSeeder implements SeedsExtensionRecords
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function seed(Application $app): array
    {
        $commands = $app->make(CommandBus::class);
        $actors = $app->make(CurrentActor::class);
        $shelf = $commands->dispatch(new CreateShelfCommand(CreateShelfData::new('Maps')));
        $filters = AgentFilters::all()->listed()->limit(QueryLimit::RECORD_LIMIT);

        foreach ($app->make(AgentsApi::class)->findMany($filters) as $agent) {
            $actors->actingAs($agent->actorId, fn () => $this->lend($commands, $shelf->id, $agent));
        }

        return [];
    }

    /**
     * Makes a loan of the agent that acts, asks it back and gives the agent its return.
     */
    private function lend(CommandBus $commands, string $shelfId, AgentContract $agent): void
    {
        $loan = $commands->dispatch(new CreateLoanCommand(CreateLoanData::new($shelfId, 'Charts')));

        $commands->dispatch(new RequestLoanCommand($loan->id, RequestLoanData::new()));

        $commands->dispatch(new GiveLoanCommand($loan->id, GiveLoanData::new($agent->actorId)));
    }
}
