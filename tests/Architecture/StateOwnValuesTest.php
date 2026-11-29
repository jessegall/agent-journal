<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Reflection\ReflectedProperty;
use App\Stacks\AgentState;
use App\Stacks\Contracts\StartPayload;
use App\Stacks\StateLoading\StateValues;
use App\Stacks\States;
use App\Stacks\StateTypes;
use App\Support\Reflector;
use Tests\Fixtures\Hooks\StateLoading\HandedCountState;
use Tests\Fixtures\Hooks\StateLoading\HandedFlagState;
use Tests\Fixtures\Hooks\StateLoading\KeptValuesState;

/**
 * A state keeps its own values as properties it sets from the start payload its constructor takes first and changes
 * itself after: a value is never a constructor parameter, and only collaborators follow the payload.
 */
final class StateOwnValuesTest extends TestCase
{
    public function test_every_registered_state_starts_from_a_payload_and_is_handed_no_value(): void
    {
        $refused = [];

        foreach ($this->app->make(StateTypes::class)->registry()->types() as $type) {
            if (str_starts_with($type->stateClass, 'Tests\\')) {
                continue;
            }

            $refused = [...$refused, ...self::handedValuesOf($type->stateClass)];

            if (! self::startsFromPayload($type->stateClass)) {
                $refused[] = "{$type->stateClass} takes no start payload first";
            }
        }

        $this->assertNoFindings($refused);
    }

    public function test_a_handed_flag_and_a_handed_count_fail_and_kept_values_pass(): void
    {
        $this->assertSame([HandedFlagState::class.'::$isOpen'], self::handedValuesOf(HandedFlagState::class));
        $this->assertSame([HandedCountState::class.'::$toolUses'], self::handedValuesOf(HandedCountState::class));
        $this->assertNoFindings(self::handedValuesOf(KeptValuesState::class));
    }

    public function test_a_state_without_a_start_payload_fails_and_one_with_it_passes(): void
    {
        $this->assertFalse(self::startsFromPayload(HandedFlagState::class));
        $this->assertTrue(self::startsFromPayload(KeptValuesState::class));
    }

    /**
     * The values the state's constructor is handed as its own parameters instead of taking them from its payload.
     *
     * @param  class-string<AgentState>  $stateClass
     * @return list<string>
     */
    private static function handedValuesOf(string $stateClass): array
    {
        $handed = array_filter(
            StateValues::dataProperties($stateClass),
            fn (ReflectedProperty $property) => $property->isPromoted(),
        );

        return array_values(array_map(
            fn (ReflectedProperty $property) => "{$stateClass}::\${$property->name()}",
            $handed,
        ));
    }

    /**
     * Whether the first parameter of the state's constructor takes start payloads, and nothing else.
     *
     * @param  class-string<AgentState>  $stateClass
     */
    private static function startsFromPayload(string $stateClass): bool
    {
        $payloadClasses = States::payloadClassesOf($stateClass);

        return $payloadClasses !== [] && array_all(
            $payloadClasses,
            fn (string $payloadClass) => Reflector::find($payloadClass)
                ->filter(fn (Reflector $payload) => $payload->is(StartPayload::class))
                ->isDefined(),
        );
    }
}
