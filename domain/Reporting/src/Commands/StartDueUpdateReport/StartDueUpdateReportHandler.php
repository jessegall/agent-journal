<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\StartDueUpdateReport;

use App\Accounts\Models\Account;
use App\Bus\Attributes\Atomic;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Reporting\Commands\StartUpdateReport\StartUpdateReportCommand;
use Domain\Reporting\Commands\Support\ReportingCommandHandler;
use Domain\Reporting\Support\ReporterStart;
use Generator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Starts the update report when the reporter is due, over the accounts it may run on.
 */
#[Atomic]
final readonly class StartDueUpdateReportHandler extends ReportingCommandHandler
{
    /**
     * @param  AccountResolver<Collection<int, Account>>  $accounts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(AccountResolver::BY_LABEL)]
        private AccountResolver $accounts,

        // ----------[ Dependencies ]----------

        private ReporterStart $start,

    ) {}

    /**
     * @return Generator<int, StartUpdateReportCommand, mixed, void>
     */
    public function handle(StartDueUpdateReportCommand $command): Generator
    {
        $accounts = $this->accounts->resolve()->map(static fn (Account $account) => $account->asResource());

        if (! $this->start->isDue($accounts)) {
            return;
        }

        yield new StartUpdateReportCommand();
    }
}
