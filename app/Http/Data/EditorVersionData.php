<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Contracts\TextRevision;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One version of a text in its history: who wrote it, when, and where it is read.
 */
#[TypeScript]
final class EditorVersionData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  CarbonInterface  $time
     * @param  string  $href
     * @param  bool  $isShown
     * @param  Option<string>  $detail  Now for the newest version, First for the oldest
     * @param  Option<string>  $change  what its writer says changed in it
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly CarbonInterface $time,
        public readonly string $href,
        public readonly bool $isShown,
        public readonly Option $detail,
        public readonly Option $change = new None(),
    ) {}

    /**
     * The version by the name of who wrote it, with its place in the history for the newest and the oldest one.
     *
     * @param  TextRevision  $revision
     * @param  array<string, string>  $names  the names of the writers by their actor id
     * @param  string  $href
     * @param  int  $newest
     * @param  bool  $isShown
     * @return self
     */
    public static function ofRevision(
        TextRevision $revision,
        array $names,
        string $href,
        int $newest,
        bool $isShown,
    ): self {
        $version = self::from([
            'key' => $revision->id,
            'name' => $names[$revision->actor_id],
            'time' => $revision->created_at,
            'href' => $href,
            'isShown' => $isShown,
        ]);

        return clone ($version, ['detail' => self::labelOf($revision, $newest)]);
    }

    /**
     * Now for the newest version and First for the oldest.
     *
     * @param  TextRevision  $revision
     * @param  int  $newest
     * @return Option<string>
     */
    private static function labelOf(TextRevision $revision, int $newest): Option
    {
        if ($revision->number === $newest) {
            return Option::fromValue(__('core.editor.now'));
        }

        return Option::when($revision->number === 1, static fn (): string => __('core.editor.first'));
    }
}
