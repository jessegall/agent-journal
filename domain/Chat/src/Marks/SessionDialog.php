<?php

declare(strict_types=1);

namespace Domain\Chat\Marks;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageComponentData;
use App\Http\Dialogs\Enums\DialogHeight;
use Domain\Chat\Attributes\OpensAtHeight;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Data\SessionMarkData;
use Domain\Chat\Resources\ChatMarkResource;
use Override;

/**
 * Opens the mark of a session start: the exact reply and the instruction file the agent was given; the summary alone for
 * a start whose instruction file could not be read.
 */
#[OpensAtHeight(DialogHeight::Middle)]
final readonly class SessionDialog implements MarkDialog
{
    /**
     * The component.
     */
    private const string COMPONENT = 'exports/SessionMark';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function version(): int
    {
        return 1;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ChatMarkResource $mark, array $payload): MarkDialogData
    {
        $component = PageComponentData::ofPage(self::class, self::COMPONENT);

        foreach (self::startIn($payload) as $start) {
            return MarkDialogData::content($mark, $component, $start, None::create());
        }

        return MarkDialogData::unavailable($mark);
    }

    /**
     * The start the payload holds; none for a payload of another shape or a start that could not be read.
     *
     * @param  array<string, mixed>  $payload
     * @return Option<SessionMarkData>
     */
    private static function startIn(array $payload): Option
    {
        $hook = $payload['hook'] ?? null;
        $file = $payload['file'] ?? null;

        $isStart = ($hook === null || is_string($hook))
            && ($file === null || is_string($file))
            && ($payload['unavailable'] ?? null) === false;

        if (! $isStart) {
            return None::create();
        }

        $start = SessionMarkData::from([
            'hook' => $hook,
            'file' => $file,
        ]);

        return Option::fromValue($start);
    }
}
