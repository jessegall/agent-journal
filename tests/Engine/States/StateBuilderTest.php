<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Exceptions\StateRefused;
use App\Engine\States\StateBuilder;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Tests\Fixtures\StateBuilder\LampState;

#[EngineTest(StateBuilder::class)]
final class StateBuilderTest extends EngineTestCase
{
    public function test_a_state_takes_the_values_it_is_given_and_keeps_its_defaults(): void
    {
        $state = app(StateBuilder::class)->build(LampState::class, ['room' => 'hall'], 'actor-1');
        $actual = app(StateBuilder::class)->valuesOf($state);

        $this->assertSame([
            'room' => 'hall',
            'isOn' => false,
        ], $actual);
    }

    public function test_a_state_built_without_a_value_it_has_no_default_for_is_refused(): void
    {
        $this->expectExceptionObject(StateRefused::missingValue(LampState::class, 'room'));

        app(StateBuilder::class)->build(LampState::class, [], 'actor-1');
    }

    public function test_a_state_built_with_a_blank_string_for_a_value_without_a_default_is_refused(): void
    {
        $this->expectExceptionObject(StateRefused::missingValue(LampState::class, 'room'));

        app(StateBuilder::class)->build(LampState::class, ['room' => ''], 'actor-1');
    }
}
