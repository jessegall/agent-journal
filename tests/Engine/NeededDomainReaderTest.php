<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\Exceptions\HandlerMissing;
use App\Engine\Bus\HandlerRegistry;
use App\Engine\Domains\Contracts\Domain;
use Domain\Autofill\AutofillDomain;
use Domain\Autofill\Tests\DraftReaderTest;
use Domain\Automation\AutomationDomain;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Delegation\DelegationDomain;
use Domain\Delegation\Tests\Commands\DispatchAgentTest;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\NotificationsDomain;
use Domain\Notifications\Tests\Automation\NotifyRecipientTest;
use Domain\Notifications\Tests\Commands\CreateNotificationTest;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Jobs\MarkNewPlanTest;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Toolkits\ToolkitsDomain;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\NeededDomainReader;

/**
 * Proves the domain selection of both isolated and shared suites.
 */
#[TestSubject(NeededDomainReader::class)]
final class NeededDomainReaderTest extends EngineTestCase
{
    public function test_a_domain_test_selects_its_owner_and_required_domains_in_boot_order(): void
    {
        $reader = new NeededDomainReader($this->app);

        $domains = $reader->neededBy(DraftReaderTest::class, $this->listed());

        $this->assertSame([ChatDomain::class, AutofillDomain::class], $domains);
    }

    public function test_a_marked_optional_domain_is_loaded_for_that_test_class(): void
    {
        $reader = new NeededDomainReader($this->app);
        $domains = $reader->neededBy(NotifyRecipientTest::class, $this->listed());

        $this->assertSame([NotificationsDomain::class, AutomationDomain::class], $domains);
    }

    public function test_a_test_gets_the_optional_domains_the_class_it_tests_is_marked_for(): void
    {
        $reader = new NeededDomainReader($this->app);
        $domains = $reader->neededBy(MarkNewPlanTest::class, $this->listed());

        $this->assertContains(PlansDomain::class, $domains);
        $this->assertContains(ChatDomain::class, $domains);
        $this->assertNotContains(CommentsDomain::class, $domains);
    }

    public function test_what_a_required_domain_requires_comes_along_and_a_test_outside_the_domains_gets_them_all(): void
    {
        $reader = new NeededDomainReader($this->app);
        $listed = $this->listed();
        $expected = [
            NotificationsDomain::class,
            ProjectsDomain::class,
            ProfilesDomain::class,
            ToolkitsDomain::class,
            DelegationDomain::class,
        ];

        $this->assertSame($expected, $reader->neededBy(DispatchAgentTest::class, $listed));
        $this->assertSame($listed, $reader->neededBy(self::class, $listed));
    }

    public function test_a_test_that_names_a_class_which_does_not_exist_is_refused(): void
    {
        $test = new #[TestSubject('Tests\\Forgotten\\Import')] class {};

        $this->expectException(LogicException::class);

        new NeededDomainReader($this->app)->neededBy($test::class, $this->listed());
    }

    public function test_a_command_from_an_unrequired_domain_is_refused_even_when_its_table_exists(): void
    {
        $reader = new NeededDomainReader($this->app);
        $domains = $reader->neededBy(CreateNotificationTest::class, $this->listed());
        config(['journal.domains' => $domains]);
        $this->restartDomains();

        $handlers = $this->app->make(HandlerRegistry::class);
        $this->assertTrue(Schema::hasTable('tasks'));
        $this->assertNotEmpty($handlers->handlerOf(CreateNotificationCommand::class));
        $this->expectExceptionObject(HandlerMissing::for(CreateTaskCommand::class));

        $handlers->handlerOf(CreateTaskCommand::class);
    }

    /**
     * The domains enabled in the full test configuration.
     *
     * @return list<class-string<Domain>>
     */
    private function listed(): array
    {
        return config('journal.domains');
    }
}
