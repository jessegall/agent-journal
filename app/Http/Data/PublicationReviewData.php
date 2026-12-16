<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What each agent that started before would get differently after publishing, with the action that publishes to them.
 */
#[TypeScript]
final class PublicationReviewData extends JournalData
{
    /**
     * The dialog component.
     */
    private const string DIALOG_COMPONENT = 'components/publishing/PublicationReviewDialog';

    /**
     * @param  list<AgentChangesData>  $agents
     * @param  Option<PageActionData>  $publish  none when every agent has the newest files
     * @param  string  $upToDate
     */
    public function __construct(
        #[DataCollectionOf(AgentChangesData::class)]
        public readonly array $agents,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $publish,
        public readonly string $upToDate,
    ) {}

    /**
     * The dialog that shows the review, under the name a page's action opens it by.
     */
    public static function pageDialog(string $name): PageDialogData
    {
        return PageDialogData::ofCoreComponent($name, self::DIALOG_COMPONENT);
    }
}
