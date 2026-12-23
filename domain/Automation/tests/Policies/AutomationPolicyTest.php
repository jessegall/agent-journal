<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Http\AutomationCommandGuard;
use Domain\Automation\Policies\AutomationPolicy;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Automation\Tests\Support\MakesAutomations;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[CoversClass(AutomationPolicy::class)]
#[CoversClass(PlaceAccessRegistry::class)]
#[CoversClass(AutomationCommandGuard::class)]
#[Tests(AutomationPolicy::class)]
final class AutomationPolicyTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_who_may_write_in_the_record_may_change_its_automations_and_who_may_read_it_sees_them(): void
    {
        $writer = $this->actor();
        $reader = $this->newActor();
        $created = $this->automationAt('2027-02-01T10:30');
        $automation = $this->stored($created->id);
        $policy = $this->app->make(AutomationPolicy::class);

        $this->assertTrue($policy->view($writer, $automation));
        $this->assertTrue($policy->update($writer, $automation));
        $this->assertTrue($policy->delete($writer, $automation));

        $this->assertTrue($policy->view($reader, $automation));
        $this->assertFalse($policy->update($reader, $automation));
        $this->assertFalse($policy->delete($reader, $automation));
    }

    public function test_nobody_may_use_a_record_no_domain_decides_about(): void
    {
        $actor = $this->actor();
        $places = $this->app->make(PlaceAccessRegistry::class);
        $unknown = new RecordReference('unheard_of', '1');

        $this->assertFalse($places->mayRead($actor, $unknown));
        $this->assertFalse($places->mayWrite($actor, $unknown));
    }

    public function test_a_page_makes_and_changes_automations_only_where_its_user_may_write(): void
    {
        $writer = $this->actor();
        $reader = $this->newActor();
        $created = $this->automationAt('2027-02-01T10:30');

        $values = CreateAutomationData::new(
            title: 'Another',
            place: $this->deskOf($writer),
            trigger: self::timeIn('2027-02-02T10:30'),
            action: self::action(),
        );

        foreach ([new CreateAutomationCommand($values), new DeleteAutomationCommand($created->id)] as $command) {
            $this->assertTrue($this->isAllowed($command, $writer));
            $this->assertFalse($this->isAllowed($command, $reader));
        }
    }

    private function isAllowed(Command $command, Actor $user): bool
    {
        return $this->app->make(AutomationCommandGuard::class)->allows($command, $user);
    }
}
