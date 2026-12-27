<?php

declare(strict_types=1);

namespace Domain\Chat\Marks;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Dialogs\Enums\DialogHeight;
use Domain\Chat\Attributes\OpensAtHeight;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Data\SessionMarkData;
use Domain\Chat\Resources\ChatMarkResource;
use Override;

/**
 * Opens the mark of a session start: the exact reply the agent was given.
 */
#[OpensAtHeight(DialogHeight::Middle)]
final readonly class SessionDialog implements MarkDialog
{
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
     * The start the payload holds; none for a payload of another shape.
     *
     * @param  array<string, mixed>  $payload
     * @return Option<SessionMarkData>
     */
    private static function startIn(array $payload): Option
    {
        $hook = $payload['hook'] ?? null;

        if ($hook !== null && ! is_string($hook)) {
            return None::create();
        }

        $start = SessionMarkData::from(['hook' => $hook]);

        return Option::fromValue($start);
    }
}
