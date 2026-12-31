<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Contracts\ChatApi;
use Domain\Terminals\Marks\PressedMenuMark;
use Illuminate\Support\Str;

/**
 * Says in the chat of a run what menu stood in its terminal and which line the journal pressed.
 */
#[DisplayOnly]
final readonly class MarkPressedMenu implements Job
{
    /**
     * The most characters shown of the question and of the line.
     */
    private const int LENGTH_LIMIT = 60;

    /**
     * @param  RunOrigin  $origin
     * @param  list<string>  $menu
     * @param  int  $line  the number of the pressed line, from 1
     */
    public function __construct(public RunOrigin $origin, public array $menu, public int $line) {}

    /**
     * Writes the line once.
     */
    public function handle(ChatApi $chat): void
    {
        $preview = __('terminals.menu_mark.pressed', [
            'question' => self::shortened($this->menu[0]),
            'line' => self::shortened($this->menu[$this->line - 1]),
        ]);

        $chat->mark(
            $this->origin,
            self::class,
            PressedMenuMark::KEY,
            (string) Str::ulid(),
            PressedMenuMark::KEY,
            $preview,
        );
    }

    /**
     * The line without its mark, cut to what fits.
     */
    private static function shortened(string $line): string
    {
        return Str::limit(Str::ltrim($line, '❯›> '), self::LENGTH_LIMIT, '…');
    }
}
