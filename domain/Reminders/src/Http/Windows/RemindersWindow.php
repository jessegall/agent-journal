<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Windows;

use App\Http\Components\Component\NativeRenderer;
use App\Http\Components\Native\NativeWindow;
use App\Web\Attributes\CopyScoped;
use App\Web\Attributes\Live;
use App\Web\Attributes\Optional as OptionalProp;
use App\Web\Attributes\WindowOnly;
use Domain\Reminders\Data\RemindersPaneData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript, NativeRenderer, WindowOnly, CopyScoped, OptionalProp, Live]
final class RemindersWindow extends NativeWindow
{
    protected const string RENDERER = 'pages/reminders/RemindersPane';

    public function __construct(string $key, public readonly RemindersPaneData $props)
    {
        parent::__construct($key);
    }
}
