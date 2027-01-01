<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(CreateLoanCommand::class)]
final class CreateLoanTest extends EngineTestCase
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

    public function test_a_loan_belongs_to_the_actor_and_its_shelf(): void
    {
        $actor = $this->actor();
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        $loan = $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, 'Odes')));

        $this->assertSame('Odes', $loan->title);
        $this->assertSame($shelf->id, $loan->shelfId);
        $this->assertSame($actor->actorId(), $loan->actorId);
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
