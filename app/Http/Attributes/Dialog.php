<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use App\Http\Dialogs\Contracts\PageDialog;
use Attribute;

/**
 * Names the dialogs a page, a layout of pages, a record or an extension opens.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Dialog
{
    /**
     * @var list<class-string<PageDialog>>
     */
    public array $dialogs;

    /**
     * @param  class-string<PageDialog>  ...$dialogs
     */
    public function __construct(string ...$dialogs)
    {
        $this->dialogs = array_values($dialogs);
    }
}
