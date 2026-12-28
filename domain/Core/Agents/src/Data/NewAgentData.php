<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new agent and its conversation start with.
 */
final class NewAgentData extends CommandData
{
    /**
     * @param  string  $provider  the key of the provider whose program it runs
     * @param  string  $model
     * @param  string  $effort
     * @param  string  $label  what the conversation is called
     * @param  Option<string>  $accountId  none lets the place choose one of those on offer
     * @param  Option<string>  $role  what it is there for, such as Code reviewer
     */
    public function __construct(
        public readonly string $provider,
        #[Max(64)]
        public readonly string $model,
        #[Max(16)]
        public readonly string $effort,
        #[Max(120)]
        public readonly string $label,
        public readonly Option $accountId = new None(),
        public readonly Option $role = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $provider
     * @param  string  $model
     * @param  string  $effort
     * @param  string  $label
     * @param  Option<string>  $accountId
     * @param  Option<string>  $role
     * @return static
     */
    public static function new(
        string $provider,
        string $model,
        string $effort,
        string $label,
        Option $accountId = new None(),
        Option $role = new None(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
