<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests;

use Acme\TestLibrary\Loans\Broadcasts\BookCarryShown;
use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Http\Pages\LoansIndexPage;
use Acme\TestLibrary\Loans\Jobs\ShowBookCarry;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Illuminate\Support\Facades\Event;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;
use Tools\PageReloads\LivePiece;
use Tools\PageReloads\SentPageReader;

#[TestSubject(ShowBookCarry::class)]
final class ShowBookCarryTest extends EngineTestCase
{
    use MigratesFixtures;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new ShelvesDomain()->migrations());
        $this->migrateFixtures(new LoansDomain()->migrations());
    }

    public function test_a_new_loan_sends_its_walk_to_every_user(): void
    {
        $viewer = $this->actingOwner();
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        Event::fake([BookCarryShown::class]);

        $loan = $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, 'Odes')));

        Event::assertDispatched(BookCarryShown::class, function (BookCarryShown $shown) use ($viewer, $loan): bool {
            $carry = $shown->broadcastWith()['__inertia']['props']['bookCarry'];

            $this->assertSame([$viewer->actorId()], $shown->viewerIds);
            $this->assertSame(BookCarryShown::SUBJECT, $shown->subject);
            $this->assertSame($loan->id, $carry['loanId']);
            $this->assertStringContainsString('.500', $carry['startsAt']);
            $this->assertGreaterThan(strtotime($carry['startsAt']), strtotime($carry['endsAt']));

            return true;
        });
    }

    public function test_the_open_page_asks_the_server_nothing_for_a_new_loan(): void
    {
        $viewer = $this->actingOwner();
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, 'Odes')));

        $pieces = $this->app->make(SentPageReader::class)
            ->piecesOf(LoansIndexPage::class, '/test-library/loans', $viewer)
            ->get();

        $carry = array_find($pieces, static fn (LivePiece $piece): bool => $piece->name === 'bookCarry');

        $this->assertContains('.'.BookCarryShown::nameAt(BookCarryShown::SUBJECT), $carry->events);
        $this->assertSame(['ShelfEvent'], $carry->fetchedAt());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class];
    }
}
