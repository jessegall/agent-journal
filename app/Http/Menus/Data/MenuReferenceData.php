<?php

declare(strict_types=1);

namespace App\Http\Menus\Data;

use App\Engine\Data\JournalData;
use App\Engine\Reflection\Reflector;
use App\Http\Menus\Attributes\ContextMenu;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu about one subject, by the mark the element it opens on carries, such as record/document:42.
 */
#[TypeScript]
final class MenuReferenceData extends JournalData
{
    public function __construct(public readonly string $mark) {}

    /**
     * The menu about the subject.
     *
     * @param  class-string  $menu
     * @param  string  $subject
     * @return self
     */
    public static function to(string $menu, string $subject): self
    {
        $key = Reflector::of($menu)->attribute(ContextMenu::class)->key;

        return new self("{$key}/{$subject}");
    }
}
