<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Domain\Projects\Models\Project;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the link step shows in place of its command once the command's code is used or gone, with what can be done
 * about it.
 */
#[TypeScript]
final class LinkNoticeData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $text
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        public readonly string $title,
        public readonly string $text,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions,
    ) {}

    /**
     * The link whose command no longer works, with the way to a new command.
     */
    public static function ended(Project $project): self
    {
        $address = route('projects.link', $project->id);
        $newCommand = PageActionData::post(__('projects.pages.setups.local.new_command_label'), $address);
        $title = __('projects.pages.setups.local.ended_title');
        $text = __('projects.pages.setups.local.ended_text');

        return new self($title, $text, [$newCommand]);
    }
}
