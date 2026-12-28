<?php

declare(strict_types=1);

namespace Tests\Engine\Data;

use App\Engine\Data\JournalResource;
use App\Engine\Data\ModelResourceFactory;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Models\Process;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Eloquent\Model;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ModelResourceFactory::class)]
final class ModelResourceFactoryTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use StartsBackgroundProcesses;

    private const array MODELS = [
        Account::class,
        Agent::class,
        DriverRun::class,
        Inbox::class,
        Process::class,
    ];

    public function test_a_resource_made_of_the_values_of_a_model_is_the_one_made_step_by_step(): void
    {
        $agent = $this->agentActor();
        $chat = $this->openInbox('Talk', [$this->actor(), $agent]);

        $this->asActor($agent, fn () => $this->domain(InboxesApi::class)->send($chat->id, 'Done.'));
        $this->backgroundProcessOf($agent, 'chat', 'judge', 'make');

        foreach (self::MODELS as $class) {
            $this->assertBothAlike($class::query()->firstOrFail());
        }

        $this->assertBothAlike(Agent::query()->select(['id', 'name'])->firstOrFail());
        $this->assertBothAlike(Agent::query()->with(['parent', 'children'])->firstOrFail());
        $this->assertBothAlike(Inbox::query()->withMembers()->firstOrFail());
        $this->assertBothAlike(Inbox::query()->firstOrFail()->messages()->firstOrFail());
    }

    /**
     * Holds the resource of a model beside the one the pipeline of its class makes from the same values.
     */
    private function assertBothAlike(Model $model): void
    {
        $class = $model->asResource()::class;
        $quick = ModelResourceFactory::make($class, clone $model);

        $this->assertTrue($quick->isDefined(), "{$class} goes the long way.");

        $slow = $class::factory()->from(clone $model);

        $this->assertSame(self::typesOf($slow), self::typesOf($quick->get()), $class);
        $this->assertEquals($slow->toArray(), $quick->get()->toArray(), $class);
    }

    /**
     * The type of each value, by the name of its property.
     *
     * @return array<string, string>
     */
    private static function typesOf(JournalResource $resource): array
    {
        return array_map(get_debug_type(...), get_object_vars($resource));
    }
}
