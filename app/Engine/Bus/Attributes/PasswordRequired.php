<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use Attribute;

/**
 * Marks a form request, or a command a page runs by its name, that only goes on once the user typed their password.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PasswordRequired
{
    /**
     * @param  string  $actionKey  the key of the text that names the action in the dialog
     */
    public function __construct(private string $actionKey) {}

    /**
     * The name of the action the dialog shows.
     */
    public function confirmedAction(): string
    {
        return __($this->actionKey);
    }
}
