<?php

declare(strict_types=1);

namespace Domain\Skills\Marks;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Dialogs\Enums\DialogHeight;
use Domain\Chat\Attributes\OpensAtHeight;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Skills\Data\SkillMarkData;
use Domain\Skills\Models\Skill;
use Illuminate\Support\Str;
use Override;

/**
 * Opens the mark of a read skill: the body that was delivered, as safe HTML, and Inspect while the same skill still
 * exists.
 */
#[OpensAtHeight(DialogHeight::Middle)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class SkillDialog implements MarkDialog
{
    private const string COMPONENT = 'exports/SkillMark';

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
        $id = $payload['id'] ?? null;
        $number = $payload['number'] ?? null;
        $body = $payload['body'] ?? null;

        $isReading = is_string($id)
            && Str::isUlid($id)
            && is_int($number)
            && is_string($payload['name'] ?? null)
            && is_string($body);

        if (! $isReading) {
            return MarkDialogData::unavailable($mark);
        }

        $component = PageComponentData::ofPage(self::class, self::COMPONENT);

        return MarkDialogData::content($mark, $component, SkillMarkData::ofBody($body, Option::fromArraysValue($payload, 'reason')), self::inspectOf($id, $number));
    }

    /**
     * Inspect, to the skill that was read, while a skill of that id and number still exists; none once it is gone.
     *
     * @param  string  $id
     * @param  int  $number
     * @return Option<PageActionData>
     */
    private static function inspectOf(string $id, int $number): Option
    {
        $skill = Skill::shownQuery()->whereKey($id)->withNumber($number)->option();

        return $skill->map(self::inspectionOf(...));
    }

    /**
     * Inspect, as a visit to the skill's page.
     */
    private static function inspectionOf(Skill $skill): PageActionData
    {
        $address = route('skills.show', ['skill' => $skill->id]);

        return PageActionData::visit(__('skills.mark.inspect'), $address);
    }
}
