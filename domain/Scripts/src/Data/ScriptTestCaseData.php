<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\States\Enums\HookType;
use Domain\Scripts\Enums\ScriptTestOutcome;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * One case of a script's test: a hook with the values a real one brings, and what the script must do with it.
 */
final class ScriptTestCaseData extends JournalData
{
    /**
     * @param  string  $trigger  the hook's name as a script writes it after ON, such as StopRequested
     * @param  string  $situation
     * @param  ScriptTestOutcome  $expected
     * @param  string  $expectedText  a text the script's output must hold
     * @param  string|Optional  $tool
     * @param  string|Optional  $command
     * @param  string|Optional  $prompt
     * @param  string|Optional  $closingWords
     * @param  bool  $isAfterRefusedStop
     */
    public function __construct(
        #[Max(60)]
        public readonly string $trigger,
        #[Max(200)]
        public readonly string $situation,
        public readonly ScriptTestOutcome $expected,
        #[Max(500)]
        public readonly string|Optional $expectedText = new Optional(),
        #[Max(120)]
        public readonly string|Optional $tool = new Optional(),
        #[Max(2000)]
        public readonly string|Optional $command = new Optional(),
        #[Max(4000)]
        public readonly string|Optional $prompt = new Optional(),
        #[Max(4000)]
        public readonly string|Optional $closingWords = new Optional(),
        public readonly bool $isAfterRefusedStop = false,
    ) {}

    /**
     * The hook call a driver makes in this case.
     */
    public function hookCall(): HookCall
    {
        $shellCall = self::textIn($this->command)
            ->map(static fn (string $command): ShellCall => ShellCall::requested('test', $command));

        $toolName = self::textIn($this->tool)->getOrElse('');

        return new HookCall(
            $this->eventName(),
            $toolName,
            $shellCall,
            $this->payload(),
            ToolType::Other,
            None::create(),
        );
    }

    /**
     * Whether the script did what the case expects: the same outcome, with the expected text in what it gave.
     *
     * @param  ScriptTestOutcome  $outcome
     * @param  list<string>  $given  its lines, refusals and commands
     * @return bool
     */
    public function isMetBy(ScriptTestOutcome $outcome, array $given): bool
    {
        $text = implode("\n", $given);

        $missing = self::textIn($this->expectedText)
            ->filterNot(static fn (string $wanted): bool => str_contains($text, $wanted));

        return $outcome === $this->expected && $missing->isEmpty();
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
     * The hook's values under the keys a provider sends them with, without those the case leaves out.
     *
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $values = [
            'tool_name' => $this->tool,
            'prompt' => $this->prompt,
            'last_assistant_message' => $this->closingWords,
            'stop_hook_active' => $this->isAfterRefusedStop,
        ];

        return new Collection($values)
            ->reject(static fn (mixed $value): bool => $value instanceof Optional)
            ->all();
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

    /**
     * The type of hook the case's trigger names; none for a name that is no type of hook.
     *
     * @return Option<HookType>
     */
    public function hookType(): Option
    {
        $type = array_find(HookType::cases(), $this->isTrigger(...));

        return Option::fromValue($type);
    }

    /**
     * The name a provider gives the hook; the trigger itself for one that names no hook.
     */
    private function eventName(): string
    {
        return $this->hookType()
            ->map(static fn (HookType $type): string => $type->value)
            ->getOrElse($this->trigger);
    }

    /**
     * Whether the case's trigger names the hook.
     */
    private function isTrigger(HookType $type): bool
    {
        return $type->name === $this->trigger;
    }
}
