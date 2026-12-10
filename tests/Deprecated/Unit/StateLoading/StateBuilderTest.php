<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\StateLoading;

use App\Deprecated\States\Exceptions\StateValuesRefused;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use App\Deprecated\States\StateLoading\StatePropertyAccess;
use App\Deprecated\States\Support\StateLoading\StateBuilder;
use Tests\Fixtures\Hooks\StateLoading\KeptValuesState;
use Tests\Fixtures\Hooks\States\FinishedSubjectList;
use Tests\Fixtures\Web\Types\BookcaseStatus;
use Tests\Deprecated\TestCase;

/**
 * One builder makes every state from its saved values: what a state keeps comes back as it was saved, and what it is
 * given to work with comes from the container and is never saved.
 */
final class StateBuilderTest extends TestCase
{
    private FinishedSubjectList $finished;

    protected function setUp(): void
    {
        parent::setUp();

        $this->finished = new FinishedSubjectList();
        $this->app->instance(FinishedSubjectList::class, $this->finished);
    }

    public function test_a_saved_state_is_built_again_with_every_value_it_kept(): void
    {
        $state = $this->build(['subject' => 'a', 'number' => 3, 'bookcase' => 'closed', 'names' => ['x', 'y']]);
        $state->close();

        $built = $this->build(StatePropertyAccess::of($state));

        $this->assertSame(StatePropertyAccess::of($state), StatePropertyAccess::of($built));
        $this->assertSame(BookcaseStatus::Closed, $built->bookcase());
        $this->assertTrue($built->isFinished());
    }

    public function test_a_collaborator_is_given_by_the_container_and_never_saved(): void
    {
        $state = $this->build(['subject' => 'a', 'number' => 3, 'bookcase' => 'open', 'names' => []]);

        $this->assertSame($this->finished, $state->finished());
        $actual = array_keys(StatePropertyAccess::of($state));
        $this->assertEqualsCanonicalizing(
            ['subject', 'number', 'bookcase', 'names', 'isOpen', 'counted'],
            $actual,
        );
    }

    public function test_a_missing_value_is_refused_by_its_type_and_name(): void
    {
        $this->expectExceptionObject(StateValuesRefused::missing('test.kept', 1, 'number'));

        $this->build(['subject' => 'a', 'bookcase' => 'open', 'names' => []]);
    }

    public function test_a_value_of_the_wrong_type_is_refused(): void
    {
        $this->expectException(StateValuesRefused::class);

        $this->build(['subject' => 'a', 'number' => 3, 'bookcase' => 'lost', 'names' => []]);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function build(array $values): KeptValuesState
    {
        $state = $this->app->make(StateBuilder::class)->restore(
            RegisteredStateType::named('test.kept', KeptValuesState::class),
            $values,
        );
        $this->assertInstanceOf(KeptValuesState::class, $state);

        return $state;
    }
}
