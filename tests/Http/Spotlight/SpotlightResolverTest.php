<?php

declare(strict_types=1);

namespace Tests\Http\Spotlight;

use App\Http\Spotlight\SpotlightResolver;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(SpotlightResolver::class)]
final class SpotlightResolverTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    public function test_the_lines_are_read_only_once_the_window_asks_for_them(): void
    {
        $this->actor();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('spotlight')
            ->reloadOnly('spotlight', fn (AssertableInertia $reload) => $reload
                ->where('spotlight', static function (Collection $lines): bool {
                    $labels = $lines->pluck('item.label')->all();

                    return in_array(__('tasks.actions.label'), $labels, true)
                        && in_array(__('notes.actions.label'), $labels, true)
                        && in_array(__('chat.actions.label'), $labels, true)
                        && ! in_array(__('core.spotlight.invite_user'), $labels, true);
                })));
    }

    public function test_more_records_ask_the_database_no_more_questions(): void
    {
        $this->actingOwner();

        $resolver = $this->app->make(SpotlightResolver::class);

        $resolver->resolve();

        $none = count($this->questionsOf($resolver->resolve(...)));

        $this->agentActor();
        $this->agentActor();
        $this->agentActor();

        $this->assertLessThanOrEqual($none, count($this->questionsOf($resolver->resolve(...))));
    }
}
