<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups;

use App\Deprecated\Http\Declarations\SetupPageCatalogue;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\ListPage\Data\PageNoticeData;
use App\Deprecated\Http\Pages\ListPage\Enums\ItemMark;
use App\Deprecated\Setups\Enums\SetupStatus;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\Resources\SetupRunResource;
use App\Deprecated\Setups\SetupCatalogue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Settings › Setups: every setup the owner was offered, where each stands, and a menu on each row to continue, start
 * or restart it.
 *
 * @extends ListPageLayout<SetupRun>
 *
 * @deprecated
 */
#[TypeScript]
final class SetupsPage extends ListPageLayout
{
    public const string COMPONENT = 'settings/Setups';

    public const string ROUTE = 'settings.setups';

    public function __construct(
        #[Hidden, FromContainer(SetupCatalogue::class)]
        public readonly SetupCatalogue $setups,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Setups';
    }

    protected function note(): string
    {
        return 'Setups you skip wait here. Restart one to go through it again.';
    }

    /**
     * @return Builder<SetupRun>
     */
    protected function query(): Builder
    {
        return SetupRun::query()->inSetupOrder();
    }

    protected function itemsOf(Collection $items): array
    {
        return array_values(array_map($this->itemOf(...), $items->all()));
    }

    protected function listSubjects(): array
    {
        return [ListSubject::of(PageData::SetupRun)];
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Settings, 'No setups', 'Setups the journal offers you show here.');
    }

    private function itemOf(SetupRun $model): ListPageItemData
    {
        $run = $model->asResource();
        $setup = $this->setups->find($run->setupKey);
        $menu = new RecordMenuTargetData(SetupPageCatalogue::SETUP_ACTIONS, SetupRun::linkType(), $run->id);
        $line = $this->lineOf($run, $setup->positionOf($run->stepKey), count($setup->steps));
        $mark = self::markOf($run);
        $markLabel = self::markLabelOf($run);

        return new ListPageItemData(
            $run->id,
            $setup->title,
            $line,
            mark: $mark,
            markLabel: $markLabel,
            contextMenu: $menu,
        );
    }

    /**
     * The dot a row leads with: done once completed, busy while in progress, none once skipped.
     */
    private static function markOf(SetupRunResource $run): ItemMark|null
    {
        return match ($run->status) {
            SetupStatus::Completed => ItemMark::Done,
            SetupStatus::Dismissed => null,
            SetupStatus::Open => ItemMark::Busy,
        };
    }

    private static function markLabelOf(SetupRunResource $run): string
    {
        return match (true) {
            $run->status === SetupStatus::Completed => 'Completed',
            $run->status === SetupStatus::Dismissed => 'Skipped',
            $run->restartedAt !== null => 'Restarted',
            default => 'In progress',
        };
    }

    /**
     * Where the run stands, in the words of the Setups list.
     */
    private function lineOf(SetupRunResource $run, int $position, int $stepCount): string
    {
        return match (true) {
            $run->status === SetupStatus::Completed => 'Completed on '.$run->completedAt?->format('j M Y'),
            $run->status === SetupStatus::Dismissed => 'Skipped on '.$run->dismissedAt?->format('j M Y'),
            $run->restartedAt !== null && $run->completedAt !== null => 'Restarted · last completed '
                .$run->completedAt->format('j M Y'),
            $run->restartedAt !== null => 'Restarted',
            default => "In progress · step {$position} of {$stepCount}",
        };
    }
}
