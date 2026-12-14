<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Enums\ScriptTestOutcome;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * One case of a script's test: a trigger with the values it brings, the type of actor it happens for, and what the
 * script must do with it.
 */
final class ScriptTestCaseData extends JournalData
{
    /**
     * The type of actor a case happens for when it names none.
     */
    private const string AGENT_TYPE = 'Agent';

    /**
     * @param  string  $trigger  the full name of a registered trigger, such as Journal.Agents.Hooks.ToolRequested
     * @param  string  $situation
     * @param  ScriptTestOutcome  $expected
     * @param  string|Optional  $expectedText
     * @param  string|Optional  $actorType  the key of the type of actor, such as Agent; an agent when left out
     * @param  array<string, mixed>  $values  the values of the trigger, by the names its values class gives them
     */
    public function __construct(
        #[Max(200)]
        public readonly string $trigger,
        #[Max(200)]
        public readonly string $situation,
        public readonly ScriptTestOutcome $expected,
        #[Max(500)]
        public readonly string|Optional $expectedText = new Optional(),
        #[Max(60)]
        public readonly string|Optional $actorType = new Optional(),
        #[Present]
        public readonly array $values = [],
    ) {}

    /**
     * Whether what the script did meets the case: the outcome it expects, with the text it names in what was given.
     *
     * @param  ScriptTestOutcome  $outcome
     * @param  list<string>  $given
     * @return bool
     */
    public function isMetBy(ScriptTestOutcome $outcome, array $given): bool
    {
        $text = implode("\n", $given);

        $missing = self::textIn($this->expectedText)
            ->filterNot(static fn (string $wanted): bool => str_contains($text, $wanted));

        return $outcome->is($this->expected) && $missing->isEmpty();
    }

    /**
     * What the case expects in words: the outcome, and the text it must hold when it names one.
     */
    public function expectation(): string
    {
        $outcome = $this->expected->label();

        return self::textIn($this->expectedText)
            ->map(static fn (string $text): string => __('scripts.test_case.expectation', [
                'outcome' => $outcome,
                'text' => $text,
            ]))
            ->getOrElse($outcome);
    }

    /**
     * The key of the type of actor the case happens for; an agent when the case names none.
     */
    public function actorTypeKey(): string
    {
        return self::textIn($this->actorType)->getOrElse(self::AGENT_TYPE);
    }

    /**
     * The text of a value the case may leave out; none for an empty one too.
     *
     * @param  string|Optional  $value
     * @return Option<string>
     */
    private static function textIn(string|Optional $value): Option
    {
        if ($value instanceof Optional) {
            return None::create();
        }

        return Option::fromValue($value, '');
    }
}
