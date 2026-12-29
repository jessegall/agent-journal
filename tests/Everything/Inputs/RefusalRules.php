<?php

declare(strict_types=1);

namespace Tests\Everything\Inputs;

use Illuminate\Validation\Factory;
use Illuminate\Validation\Validator;

/**
 * The rules by which a call was refused, taken from its checks, as some are only named deep in the work.
 */
final class RefusalRules
{
    /**
     * The checks made since the last call.
     *
     * @var list<Validator>
     */
    private array $checks = [];

    private function __construct() {}

    /**
     * Keeps every check the application makes from now on.
     */
    public static function listenTo(Factory $validators): self
    {
        $refusals = new self();

        $validators->resolver(static fn (
            mixed $translator,
            array $values,
            array $rules,
            array $messages,
            array $names,
        ): Validator => (
            $refusals->checks[] = new Validator($translator, $values, $rules, $messages, $names)
        ));

        return $refusals;
    }

    /**
     * Forgets the checks made so far.
     */
    public function forget(): void
    {
        $this->checks = [];
    }

    /**
     * The rules of every check that refused something, by their field.
     *
     * @return array<string, mixed>
     */
    public function refusing(): array
    {
        $refusing = array_filter($this->checks, static fn (Validator $check): bool => $check->errors()->isNotEmpty());

        return array_merge(
            ...array_map(static fn (Validator $check): array => $check->getRules(), array_values($refusing)),
        );
    }
}
