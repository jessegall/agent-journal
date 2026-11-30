<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use Domain\Comments\Http\Pages\Records\Partials\RecordComments;
use Domain\Tasks\Http\Pages\Tasks\Partials\TaskLogsTab;
use Domain\Tasks\Http\Pages\Tasks\Partials\TaskProofsTab;
use Domain\Tasks\Http\Pages\Tasks\Partials\TaskWaitsTab;

use App\Http\Pages\Page;

use App\Settings\Enums\ActionMethod;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Collection\LayoutFactValueData;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Publication\PublicationTab;
use Domain\Comments\Data\RecordCommentsPartData;
use Domain\Tasks\Data\TaskLogsPartData;
use Domain\Tasks\Data\TaskProofsPartData;
use Domain\Tasks\Data\TaskReaderData;
use Domain\Tasks\Data\TaskWaitItemData;
use Domain\Tasks\Data\TaskWaitsPartData;
use Domain\Tasks\Values\TaskBriefLocation;
use Spatie\LaravelData\Optional;

/**
 * A task's reader as the shared reader recipe: its number above the wrapping title, its brief, the start, block and
 * cancel it allows as forms, its facts, and its Waits, Logs and Proofs as tabs of native parts, of which only
 * the one the reader opened was read.
 */
final readonly class TasksShow extends Page
{
    public const int EXCERPT_CHARACTERS = 2000;

    private const string EXCERPT_GONE = 'That passage of the brief is no longer there; search again.';

    public function page(TaskReaderData $reader): DetailPage
    {
        return $this->pageWithBrief($reader, LayoutPartData::build()
            ->asText()
            ->key('brief')
            ->value($reader->brief)
            ->finish());
    }

    /**
     * The reader opened at a brief excerpt search found: the Brief tab shows the brief from that excerpt on, or says
     * the excerpt is gone when the brief changed since, with no fallback to the summary.
     */
    public function pageAtExcerpt(TaskReaderData $reader, TaskBriefLocation $excerpt): DetailPage
    {
        if (! $excerpt->isOpenIn($reader->brief, $reader->revision)) {
            return $this->pageWithBrief($reader, LayoutPartData::build()
                ->asText()
                ->key('brief')
                ->value(self::EXCERPT_GONE)
                ->style('muted')
                ->finish());
        }

        $excerpt = $excerpt->excerptOf($reader->brief, $reader->revision, self::EXCERPT_CHARACTERS);

        return $this->pageWithBrief($reader, LayoutPartData::build()
            ->asText()
            ->key('brief')
            ->value($excerpt)
            ->finish());
    }

    private function pageWithBrief(TaskReaderData $reader, LayoutPartData $brief): DetailPage
    {
        return DetailPage::build()->title($reader->title)->finish()
            ->above(LayoutPartData::build()
                ->asText()
                ->key('number')
                ->value("Task {$reader->number}")
                ->style('code')
                ->finish())
            ->summarising($reader->brief)
            ->withActions(...$this->actionsOf($reader))
            ->withFacts(...$this->factsOf($reader))
            ->withTabs(
                PublicationTab::deferred('waits', 'Waits', fn () => $this->waitsOf($reader)),
                PublicationTab::deferred('logs', 'Logs', fn () => $this->logsOf($reader)),
                PublicationTab::deferred('proofs', 'Proofs', fn () => $this->proofsOf($reader)),
                PublicationTab::deferred('comments', 'Comments', fn () => LayoutPartData::build()
                    ->asNative()
                    ->key('comments')
                    ->native(
                        RecordComments::from([
                                    'key' => 'record-comments',
                                    'props' => RecordCommentsPartData::from([
                                    'comments' => $reader->comments,
                                    'target' => $reader->label,
                                ]),
                                ]),
                    )
                    ->finish()),
                PublicationTab::deferred('brief', 'Brief', fn () => $brief),
            );
    }

    /**
     * @return list<LayoutPartData>
     */
    private function actionsOf(TaskReaderData $reader): array
    {
        $fixed = [
            'revision' => $reader->revision,
            'run' => $reader->actions->runNumber,
        ];

        $address = fn (string $name) => route("tasks.{$name}", ['task' => $reader->number], false);

        $post = fn (string $name) => LayoutFormData::build()
            ->method(ActionMethod::Post)
            ->href($address($name))
            ->fixed($fixed)
            ->isKeyed(true)
            ->finish();

        $startRefusal = $reader->actions->startReason instanceof Optional
            ? 'You may not start this task.'
            : $reader->actions->startReason;

        $parts = [
            $reader->actions->canStart
                ? LayoutPartData::build()
                    ->asForm()
                    ->key('start')
                    ->form($post('start'))
                    ->style('inline')
                    ->children(
                        LayoutPartData::build()
                            ->asAction()
                            ->key('start-send')
                            ->label('Start')
                            ->action(LayoutActionData::build()->submits(true)->finish())
                            ->style('primary')
                            ->finish(),
                    )
                    ->finish()
                : LayoutPartData::build()
                    ->asAction()
                    ->key('start')
                    ->label('Start')
                    ->action(LayoutActionData::build()->reason($startRefusal)->finish())
                    ->finish(),
        ];

        foreach ([
            'block' => $reader->actions->canBlock,
            'cancel' => $reader->actions->canCancel,
        ] as $name => $can) {
            if ($can) {
                $parts[] = LayoutPartData::build()
                    ->asForm()
                    ->key($name)
                    ->form($post($name))
                    ->style('inline')
                    ->children(
                        LayoutPartData::build()
                            ->asField()
                            ->key('reason')
                            ->label('Reason')
                            ->field(LayoutFieldData::build()->name('reason')->finish())
                            ->style('text')
                            ->finish(),
                        LayoutPartData::build()
                            ->asAction()
                            ->key("{$name}-send")
                            ->label(ucfirst($name))
                            ->action(LayoutActionData::build()->submits(true)->finish())
                            ->finish(),
                    )
                    ->finish();
            }
        }

        return $parts;
    }

    /**
     * @return list<LayoutRowData>
     */
    private function factsOf(TaskReaderData $reader): array
    {
        $facts = [self::factRow('state', 'State', $reader->status->badge()[0])];

        $holder = $reader->holder instanceof Optional ? 'Nobody yet' : $reader->holder->label();
        $facts[] = self::factRow('holder', 'Holder', $holder);

        if (! $reader->waits instanceof Optional) {
            $facts[] = self::taskLinksRow('waits', 'Waits for', $reader->waits->waitsFor);
            $facts[] = self::taskLinksRow('holds-up', 'Holds up', $reader->waits->holdsUp);
        }

        if (! $reader->latestRun instanceof Optional) {
            $facts[] = self::factRow('run', 'Latest run', (string) $reader->latestRun);
        }

        if (! $reader->focusedBy instanceof Optional) {
            $facts[] = self::factRow('focus', 'In focus of', $reader->focusedBy);
        }

        foreach ([
            'block' => [
                'Blocked because',
                $reader->blockReason,
            ],
            'result' => [
                'Result',
                $reader->resultNote,
            ],
            'cancel' => [
                'Cancelled because',
                $reader->cancelReason,
            ],
        ] as $key => [$label, $text]) {
            if (! $text instanceof Optional && $text !== '') {
                $facts[] = self::factRow($key, $label, $text);
            }
        }

        return $facts;
    }

    private function waitsOf(TaskReaderData $reader): LayoutPartData
    {
        if ($reader->waits instanceof Optional || $reader->waitActions instanceof Optional) {
            return LayoutPartData::build()
                ->asNotice()
                ->key('waits')
                ->style('empty')
                ->title('The waits could not be read.')
                ->finish();
        }

        return LayoutPartData::build()
            ->asNative()
            ->key('waits')
            ->native(
                TaskWaitsTab::from([
                            'key' => 'task-waits-tab',
                            'props' => TaskWaitsPartData::from([
                            'waits' => $reader->waits,
                            'actions' => $reader->waitActions,
                            'number' => $reader->number,
                        ]),
                        ]),
            )
            ->finish();
    }

    private function logsOf(TaskReaderData $reader): LayoutPartData
    {
        if ($reader->logs instanceof Optional) {
            return LayoutPartData::build()
                ->asNotice()
                ->key('logs')
                ->style('empty')
                ->title('The logs could not be read.')
                ->finish();
        }

        return LayoutPartData::build()
            ->asNative()
            ->key('logs')
            ->native(
                TaskLogsTab::from([
                    'key' => 'task-logs-tab',
                    'props' => TaskLogsPartData::from(['logs' => $reader->logs]),
                ]),
            )
            ->finish();
    }

    private function proofsOf(TaskReaderData $reader): LayoutPartData
    {
        if ($reader->proofs instanceof Optional) {
            return LayoutPartData::build()
                ->asNotice()
                ->key('proofs')
                ->style('empty')
                ->title('The proofs could not be read.')
                ->finish();
        }

        return LayoutPartData::build()
            ->asNative()
            ->key('proofs')
            ->native(
                TaskProofsTab::from([
                    'key' => 'task-proofs-tab',
                    'props' => TaskProofsPartData::from(['proofs' => $reader->proofs]),
                ]),
            )
            ->finish();
    }

    /**
     * A fact whose value is the numbers of the tasks on the other side of a wait, each opening its task; none says so.
     *
     * @param  list<TaskWaitItemData>  $items
     */
    private static function taskLinksRow(string $key, string $label, array $items): LayoutRowData
    {
        $numbers = array_values(array_filter(
            array_map(fn (TaskWaitItemData $item) => $item->number, $items),
            fn (string|Optional $number) => ! $number instanceof Optional,
        ));

        if ($numbers === []) {
            return self::factRow($key, $label, 'None');
        }

        return LayoutRowData::build()
            ->key($key)
            ->label($label)
            ->fact(
                LayoutFactValueData::build()
                    ->linkedPieces(
                        array_map(
                            fn (string $number) => [
                                $number,
                                route('tasks.task', ['task' => $number], false),
                            ],
                            $numbers,
                        ),
                    )
                    ->finish(),
            )
            ->finish();
    }

    private static function factRow(string $key, string $label, string $value): LayoutRowData
    {
        return LayoutRowData::build()->key($key)->label($label)->value($value)->finish();
    }
}
