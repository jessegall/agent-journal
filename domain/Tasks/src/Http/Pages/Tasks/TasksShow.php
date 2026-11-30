<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Collection\LayoutFactValueData;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Field\Enums\FieldStyle;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Form\Enums\FormStyle;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Publication\PublicationTab;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use App\Settings\Enums\ActionMethod;
use Domain\Comments\Data\RecordCommentsPartData;
use Domain\Comments\Http\Pages\Records\Partials\RecordComments;
use Domain\Tasks\Data\TaskLogsPartData;
use Domain\Tasks\Data\TaskProofsPartData;
use Domain\Tasks\Data\TaskReaderData;
use Domain\Tasks\Data\TaskWaitItemData;
use Domain\Tasks\Data\TaskWaitsPartData;
use Domain\Tasks\Http\Pages\Tasks\Partials\TaskLogsTab;
use Domain\Tasks\Http\Pages\Tasks\Partials\TaskProofsTab;
use Domain\Tasks\Http\Pages\Tasks\Partials\TaskWaitsTab;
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
        return $this->pageWithBrief($reader, LayoutText::build()
            ->key('brief')
            ->text($reader->brief)
            ->finish());
    }

    /**
     * The reader opened at a brief excerpt search found: the Brief tab shows the brief from that excerpt on, or says
     * the excerpt is gone when the brief changed since, with no fallback to the summary.
     */
    public function pageAtExcerpt(TaskReaderData $reader, TaskBriefLocation $excerpt): DetailPage
    {
        if (! $excerpt->isOpenIn($reader->brief, $reader->revision)) {
            return $this->pageWithBrief($reader, LayoutText::build()
                ->key('brief')
                ->text(self::EXCERPT_GONE)
                ->style(TextStyle::Muted)
                ->finish());
        }

        $excerpt = $excerpt->excerptOf($reader->brief, $reader->revision, self::EXCERPT_CHARACTERS);

        return $this->pageWithBrief($reader, LayoutText::build()
            ->key('brief')
            ->text($excerpt)
            ->finish());
    }

    private function pageWithBrief(TaskReaderData $reader, Component $brief): DetailPage
    {
        return DetailPage::build()->title($reader->title)->finish()
            ->above(LayoutText::build()
                ->key('number')
                ->text("Task {$reader->number}")
                ->style(TextStyle::Code)
                ->finish())
            ->summarising($reader->brief)
            ->withActions(...$this->actionsOf($reader))
            ->withFacts(...$this->factsOf($reader))
            ->withTabs(
                PublicationTab::deferred('waits', 'Waits', fn () => $this->waitsOf($reader)),
                PublicationTab::deferred('logs', 'Logs', fn () => $this->logsOf($reader)),
                PublicationTab::deferred('proofs', 'Proofs', fn () => $this->proofsOf($reader)),
                PublicationTab::deferred('comments', 'Comments', fn () => RecordComments::from([
                    'key' => 'comments',
                    'props' => RecordCommentsPartData::from([
                        'comments' => $reader->comments,
                        'target' => $reader->label,
                    ]),
                ])),
                PublicationTab::deferred('brief', 'Brief', fn () => $brief),
            );
    }

    /**
     * @return list<Component>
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
                ? LayoutForm::build()
                    ->key('start')
                    ->form($post('start'))
                    ->style(FormStyle::Inline)
                    ->children(
                        LayoutAction::build()
                            ->key('start-send')
                            ->label('Start')
                            ->action(LayoutActionData::build()->submits(true)->finish())
                            ->style(ActionStyle::Primary)
                            ->finish(),
                    )
                    ->finish()
                : LayoutAction::build()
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
                $parts[] = LayoutForm::build()
                    ->key($name)
                    ->form($post($name))
                    ->style(FormStyle::Inline)
                    ->children(
                        LayoutField::build()
                            ->key('reason')
                            ->label('Reason')
                            ->field(LayoutFieldData::build()->name('reason')->finish())
                            ->style(FieldStyle::Text)
                            ->finish(),
                        LayoutAction::build()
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

    private function waitsOf(TaskReaderData $reader): Component
    {
        if ($reader->waits instanceof Optional || $reader->waitActions instanceof Optional) {
            return LayoutNotice::build()
                ->key('waits')
                ->style(NoticeStyle::Empty)
                ->title('The waits could not be read.')
                ->finish();
        }

        return TaskWaitsTab::from([
            'key' => 'waits',
            'props' => TaskWaitsPartData::from([
                'waits' => $reader->waits,
                'actions' => $reader->waitActions,
                'number' => $reader->number,
            ]),
        ]);
    }

    private function logsOf(TaskReaderData $reader): Component
    {
        if ($reader->logs instanceof Optional) {
            return LayoutNotice::build()
                ->key('logs')
                ->style(NoticeStyle::Empty)
                ->title('The logs could not be read.')
                ->finish();
        }

        return TaskLogsTab::from([
            'key' => 'logs',
            'props' => TaskLogsPartData::from(['logs' => $reader->logs]),
        ]);
    }

    private function proofsOf(TaskReaderData $reader): Component
    {
        if ($reader->proofs instanceof Optional) {
            return LayoutNotice::build()
                ->key('proofs')
                ->style(NoticeStyle::Empty)
                ->title('The proofs could not be read.')
                ->finish();
        }

        return TaskProofsTab::from([
            'key' => 'proofs',
            'props' => TaskProofsPartData::from(['proofs' => $reader->proofs]),
        ]);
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
