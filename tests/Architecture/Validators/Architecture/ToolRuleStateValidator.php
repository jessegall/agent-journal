<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use App\Engine\Reflection\Reflector;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateReceiver;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds the states and behaviours that answer a request for a tool without rules given beforehand, so an agent would wait
 * for them at every tool.
 *
 * @extends CodeValidator<string>
 */
final readonly class ToolRuleStateValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'tool-rule-states:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $silent = [];

        foreach ($file->reflectors() as $reflector) {
            if (self::handlesToolsSilently($reflector)) {
                $silent[] = $reflector->name();
            }
        }

        return $silent;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Say beforehand which tools the state refuses: implement ToolRuleSource, with HasNoToolRules for a state '
            .'that only follows tools, and with ToolRuleData::leaveToStates for the tools it has to see itself.';
    }

    // ----------[ Internals ]----------

    /**
     * Whether the class answers a request for a tool and gives no rules.
     *
     * @param  Reflector<object>  $reflector
     * @return bool
     */
    private static function handlesToolsSilently(Reflector $reflector): bool
    {
        if (! $reflector->isSubclassOf(StateReceiver::class) || $reflector->implements(ToolRuleSource::class)) {
            return false;
        }

        foreach ($reflector->methods() as $method) {
            foreach ($method->findAttribute(Hook::class) as $hook) {
                if ($hook->type->is(HookType::ToolRequested)) {
                    return true;
                }
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a state that answers tools without rules is found',
                        ['tests/Fixtures/ToolRuleStates/SilentState.php'],
                        ['Tests\Fixtures\ToolRuleStates\SilentState'],
                    ),
                    new FixtureCase(
                        'a state that gives rules is left alone',
                        ['tests/Fixtures/ToolRuleStates/SpeakingState.php'],
                        [],
                    ),
                ];
            }
        };
    }
}
