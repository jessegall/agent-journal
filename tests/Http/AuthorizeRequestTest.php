<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Authorization\Policy;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Reflection\Reflector;
use App\Http\Middleware\AuthorizeRequest;
use App\Http\Support\RouteClass;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Http\Dialogs\ReadApprovalDialog;
use Domain\Integrations\Mcp\Tools\DeleteIntegrationAccountTool;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Every way into a record with a policy: a page, an action, a dialog and a tool.
 */
#[TestSubject(AuthorizeRequest::class)]
final class AuthorizeRequestTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    public function test_laravel_finds_the_policy_of_every_record_an_entry_declares_with_its_ability(): void
    {
        $gate = $this->app->make(Gate::class);
        $policies = array_merge(...array_map(self::policiesOf(...), $this->entries()));

        $this->assertNotEmpty($policies);

        foreach ($policies as $policy) {
            $found = $gate->getPolicyFor($policy->model);

            $this->assertIsObject($found, $policy->model);

            $hasAbility = Reflector::of($found)->hasMethod($policy->ability->value);

            $this->assertTrue($hasAbility, "{$policy->model} {$policy->ability->value}");
        }
    }

    public function test_a_tool_answers_a_refused_record_as_one_that_does_not_exist(): void
    {
        $this->fakeSecrets();

        $refused = $this->waitingAccount($this->newActor())->id;
        $missing = (string) Str::ulid();

        $this->actor();
        $this->current()->actAs($this->agentActor());

        foreach ([$refused, $missing] as $accountId) {
            JournalServer::tool(DeleteIntegrationAccountTool::class, ['account' => $accountId])
                ->assertHasErrors([__('core.policy.unavailable')]);
        }

        $this->assertDatabaseHas('integration_accounts', ['id' => $refused]);
    }

    public function test_an_entry_without_a_policy_stays_open(): void
    {
        $this->actor();

        $this->get('/settings')->assertOk();
    }

    /**
     * The pages, controllers and tools of the journal that run.
     *
     * @return list<class-string>
     */
    private function entries(): array
    {
        $routes = $this->app->make(Router::class)->getRoutes()->getRoutes();

        $routed = array_map(
            static fn (Route $route): string => RouteClass::of($route)->getOrElse(''),
            $routes,
        );

        return array_values(array_unique(array_filter([
            ...$routed,
            ...$this->app->make(Journal::class)->tools()->names(),
            ReadApprovalDialog::class,
        ])));
    }

    /**
     * The policies the entry declares.
     *
     * @param  class-string  $entry
     * @return list<Policy>
     */
    private static function policiesOf(string $entry): array
    {
        return [...Reflector::of($entry)->attributes(Policy::class)];
    }
}
