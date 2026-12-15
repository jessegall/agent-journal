<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use Override;

/**
 * Keeps a value of the choice in the screen's values and goes on, such as where the journal runs.
 */
final readonly class SetValue extends ItemAction
{
    /**
     * @param  string  $name  The value's name in the screen's values.
     * @param  string  $value  What it is set to.
     */
    public function __construct(
        private string $name,
        private string $value,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return 'set_value';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): array
    {
        return [
            'name' => $this->name,
            'value' => $this->value,
        ];
    }
}
