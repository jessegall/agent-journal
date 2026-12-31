<?php

declare(strict_types=1);

namespace Domain\Metrics\Mcp;

use App\Engine\Attributes\RawData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Laravel\Mcp\Request;

/**
 * The arguments an agent sends a metric tool, read one by one.
 */
final readonly class MetricArguments
{
    /**
     * @param  array<string, mixed>  $values
     */
    private function __construct(
        #[RawData('the arguments of a metric tool as an agent sends them')]
        private array $values,
    ) {}

    /**
     * The arguments of the call.
     */
    public static function of(Request $request): self
    {
        return new self($request->all());
    }

    /**
     * Whether the argument was sent.
     */
    public function has(string $name): bool
    {
        return isset($this->values[$name]);
    }

    /**
     * The argument as it was sent; none when it was left out.
     *
     * @param  string  $name
     * @return Option<mixed>
     */
    public function value(string $name): Option
    {
        return Option::fromValue($this->values[$name] ?? null);
    }

    /**
     * The argument as trimmed words; none when it was left out or is no text.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function words(string $name): Option
    {
        $value = $this->values[$name] ?? null;

        if (! is_string($value) && ! is_int($value)) {
            return new None();
        }

        return Option::fromValue(trim((string) $value));
    }

    /**
     * Whether the argument says yes.
     */
    public function isYes(string $name): bool
    {
        return in_array($this->values[$name] ?? false, [true, 'true', 1, '1'], true);
    }
}
