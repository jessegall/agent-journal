<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Machinery;

use App\Domains\DependedDomainValidator;
use Domain\Questions\Tests\Fixtures\DependedDomains\MailListener;
use Domain\Questions\Tests\Fixtures\DependedDomains\PlainListener;
use Domain\Questions\Tests\Fixtures\DependedDomains\QuestionsListener;
use Domain\Questions\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Settings\SwitchesDomainsOff;

/**
 * A handler or listener marked #[DependsOn] runs only while every domain it names is installed and on.
 */
#[TestsMachinery(DependedDomainValidator::class)]
final class DependedDomainValidatorTest extends TestCase
{
    use RefreshHookDatabase;
    use SwitchesDomainsOff;

    public function test_an_unmarked_class_always_runs(): void
    {
        $this->assertTrue($this->app->make(DependedDomainValidator::class)->isRunnable(PlainListener::class));
    }

    public function test_a_class_marked_on_an_installed_domain_that_is_on_runs(): void
    {
        $this->assertTrue($this->app->make(DependedDomainValidator::class)->isRunnable(QuestionsListener::class));
    }

    public function test_a_class_marked_on_a_switched_off_domain_is_skipped(): void
    {
        $this->switchDomainOff('questions');

        $this->assertFalse($this->app->make(DependedDomainValidator::class)->isRunnable(QuestionsListener::class));
    }

    public function test_a_class_marked_on_a_domain_that_is_not_installed_is_skipped(): void
    {
        $this->assertFalse($this->app->make(DependedDomainValidator::class)->isRunnable(MailListener::class));
    }
}
