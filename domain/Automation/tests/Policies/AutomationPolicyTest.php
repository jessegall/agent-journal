<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Records\RecordReference;
use App\Http\Actions\PageCommandAccess;
use App\Http\Exceptions\ActionRefused;
use Domain\Automation\Commands\ChangeAutomationDraft\ChangeAutomationDraftCommand;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\DeleteAutomationDraft\DeleteAutomationDraftCommand;
use Domain\Automation\Commands\RunAutomationDraft\RunAutomationDraftCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\RunCheck\RunCheckCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\TryAutomationRunAgain\TryAutomationRunAgainCommand;
use Domain\Automation\Commands\TurnOnAutomationDraft\TurnOnAutomationDraftCommand;
use Domain\Automation\Data\ChangeAutomationDraftData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\CreateAutomationDraftData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Http\AutomationCommandGuard;
use Domain\Automation\Policies\AutomationPolicy;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[CoversClass(AutomationPolicy::class)]
#[CoversClass(PlaceAccessRegistry::class)]
#[CoversClass(AutomationCommandGuard::class)]
#[TestSubject(AutomationPolicy::class)]
final class AutomationPolicyTest extends EngineTestCase
{
    use MakesAutomations;
    use SeedsAccounts;

    public function test_every_user_changes_automations_and_the_agent_of_somebody_else_does_not(): void
    {
        $writer = $this->actor();
        $reader = $this->newActor();
        $other = $this->agentActor();
        $created = $this->automationAt('2027-02-01T10:30');
        $automation = $this->stored($created->id);
        $policy = $this->app->make(AutomationPolicy::class);

        $this->assertTrue($policy->view($writer, $automation));
        $this->assertTrue($policy->update($writer, $automation));
        $this->assertTrue($policy->delete($writer, $automation));

        $this->assertTrue($policy->view($reader, $automation));
        $this->assertTrue($policy->update($reader, $automation));
        $this->assertTrue($policy->delete($reader, $automation));

        $this->assertFalse($policy->update($other, $automation));
        $this->assertFalse($policy->delete($other, $automation));
    }

    public function test_nobody_may_use_a_record_no_domain_decides_about(): void
    {
        $actor = $this->actor();
        $places = $this->app->make(PlaceAccessRegistry::class);
        $unknown = new RecordReference('unheard_of', '1');

        $this->assertFalse($places->mayRead($actor, $unknown));
        $this->assertFalse($places->mayWrite($actor, $unknown));
    }

    public function test_a_page_makes_automations_only_where_its_user_may_write_and_every_user_changes_them(): void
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

        $draft = $this->dispatch(new CreateAutomationDraftCommand(CreateAutomationDraftData::new($values->place, [])));
        $request = RunNowData::new('first');

        $commands = [
            new CreateAutomationCommand($values),
            new RunAutomationNowCommand($created->id, $request),
            new RunCheckCommand($created->id, 1),
            new SwitchAutomationCommand($created->id, SwitchAutomationData::new(false, 1)),
            new TryAutomationRunAgainCommand($created->id, 'run'),
            new DeleteAutomationCommand($created->id),
            new ChangeAutomationDraftCommand($draft->id, ChangeAutomationDraftData::new([])),
            new RunAutomationDraftCommand($draft->id, 1, $request),
            new TurnOnAutomationDraftCommand($draft->id, 1),
            new DeleteAutomationDraftCommand($draft->id),
        ];

        foreach ($commands as $command) {
            $this->assertTrue($this->isAllowed($command, $writer), $command::class);
            $isMaking = $command instanceof CreateAutomationCommand;

            $this->assertSame(! $isMaking, $this->isAllowed($command, $reader), $command::class);
        }
    }

    private function isAllowed(Command $command, Actor $user): bool
    {
        $access = $this->app->make(PageCommandAccess::class);

        try {
            $this->asActor($user, static fn () => $access->assertAllowed($command));
        } catch (ActionRefused|NotFoundHttpException) {
            return false;
        }

        return true;
    }
}
