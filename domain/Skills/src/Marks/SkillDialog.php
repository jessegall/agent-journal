<?php

declare(strict_types=1);

namespace Domain\Skills\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Data\PageComponentData;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Models\ChatMark;
use Domain\Skills\Data\SkillMarkData;
use Domain\Skills\Models\Skill;
use Illuminate\Support\Str;
use Override;

/**
 * Opens the mark of a read skill: the body that was delivered, as safe HTML, and Inspect while the same skill still
 * exists.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class SkillDialog implements MarkDialog
{
    /**
     * The component.
     */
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
    public function read(ChatMark $mark, array $payload): MarkDialogData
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

        return MarkDialogData::content($mark, $component, self::contentOf($body), self::inspectOf($id, $number));
    }

    /**
     * The body that was read, as safe HTML.
     */
    private static function contentOf(string $body): SkillMarkData
    {
        return SkillMarkData::from(['html' => SafeMarkdown::htmlOf($body)]);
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
        $skill = Skill::query()->whereKey($id)->withNumber($number)->option();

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
