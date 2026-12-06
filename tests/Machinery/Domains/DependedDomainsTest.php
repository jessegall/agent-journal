<?php

declare(strict_types=1);

namespace Tests\Machinery\Domains;

use App\Domains\DependedDomains;
use Domain\Questions\QuestionsDomain;
use Tests\Fixtures\DependedDomains\MailListener;
use Tests\Fixtures\DependedDomains\PlainListener;
use Tests\Fixtures\DependedDomains\QuestionsListener;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Settings\SwitchesDomainsOff;
use Tests\TestCase;

/**
 * A handler or listener marked #[DependsOn] runs only while every domain it names is installed and on.
 */
#[TestsMachinery(DependedDomains::class)]
final class DependedDomainsTest extends TestCase
{
    use RefreshHookDatabase;
    use SwitchesDomainsOff;

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(QuestionsDomain::class);
    }

    public function test_an_unmarked_class_always_runs(): void
    {
        $this->assertTrue($this->app->make(DependedDomains::class)->isRunnable(PlainListener::class));
    }

    public function test_a_class_marked_on_an_installed_domain_that_is_on_runs(): void
    {
        $this->assertTrue($this->app->make(DependedDomains::class)->isRunnable(QuestionsListener::class));
    }

    public function test_a_class_marked_on_a_switched_off_domain_is_skipped(): void
    {
        $this->switchDomainOff('questions');

        $this->assertFalse($this->app->make(DependedDomains::class)->isRunnable(QuestionsListener::class));
    }

    public function test_a_class_marked_on_a_domain_that_is_not_installed_is_skipped(): void
    {
        $this->assertFalse($this->app->make(DependedDomains::class)->isRunnable(MailListener::class));
    }
}
