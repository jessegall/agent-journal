<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Bus\Command;
use App\Engine\Data\JournalData;
use App\Engine\Domains\Contracts\ShippedRecord;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Pages\Contracts\RecordAction;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The actions a record offers, the same in the menu of its list item and on its reader: the leading ones, the others, and
 * the forms some of them open. A domain's subclass builds them from its model in a from<Model>() method.
 */
#[TypeScript]
class RecordActionsData extends JournalData
{
    /**
     * @param  list<PageActionData>  $actions
     * @param  list<PageActionData>  $primaryActions
     * @param  list<CreationFormData>  $forms
     * @param  Option<PageActionData>  $delete
     */
    public function __construct(
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $primaryActions,
        #[DataCollectionOf(CreationFormData::class)]
        public readonly array $forms,
        public readonly Option $delete,
    ) {}

    /**
     * The actions in their order.
     *
     * @param  list<PageActionData>  $actions
     * @return static
     */
    public static function of(array $actions): static
    {
        return static::from(['actions' => $actions]);
    }

    /**
     * What a record in its status offers, each action at its own place.
     *
     * @param  list<RecordAction>  $offered
     * @param  string  $recordId
     * @return self
     */
    public static function offered(array $offered, string $recordId): self
    {
        $actions = self::of([]);

        foreach ($offered as $action) {
            $actions = $action->addTo($actions, $recordId);
        }

        return $actions;
    }

    /**
     * The actions with what a user does with a shipped record: reset its changed parts, answer a new version and take a
     * reset back.
     *
     * @param  ShippedRecord  $record
     * @param  string  $recordId
     * @param  ShippedCommands  $commands
     * @param  array<string, string>  $labels  the word for each part
     * @return static
     */
    public function withShippedActions(
        ShippedRecord $record,
        string $recordId,
        ShippedCommands $commands,
        array $labels,
    ): static {
        $changed = $record->changedParts();
        $newParts = $record->partsWithNewVersion();
        $actions = $this;

        if ($newParts !== []) {
            $values = ['parts' => $newParts];
            $take = PageActionData::ofCommand(__('core.shipped.take'), $commands->reset, $recordId, $values);
            $keep = PageActionData::ofCommand(__('core.shipped.keep'), $commands->keep, $recordId, $values);

            $actions = $actions->withAction($take->withConfirm(__('core.shipped.reset_question')))->withAction($keep);
        }

        $resetOneByOne = count($changed) > 1 ? $changed : [];

        foreach ($resetOneByOne as $part) {
            $label = __('core.shipped.reset_part', ['part' => $labels[$part]]);
            $reset = PageActionData::ofCommand($label, $commands->reset, $recordId, ['parts' => [$part]]);

            $actions = $actions->withAction($reset->withConfirm(__('core.shipped.reset_question')));
        }

        if ($changed !== []) {
            $reset = PageActionData::ofCommand(__('core.shipped.reset'), $commands->reset, $recordId, [
                'parts' => $changed,
            ]);

            $actions = $actions->withAction($reset->withConfirm(__('core.shipped.reset_question')));
        }

        if ($record->replacedParts() !== []) {
            $takeBack = PageActionData::ofCommand(__('core.shipped.take_back'), $commands->takeBack, $recordId);

            $actions = $actions->withAction($takeBack);
        }

        return $actions;
    }

    /**
     * The actions with one more at their end.
     */
    public function withAction(PageActionData $action): static
    {
        return clone ($this, ['actions' => [...$this->actions, $action]]);
    }

    /**
     * The actions with the record's delete, kept apart so whatever draws them draws it last; it needs a confirmation
     * first.
     *
     * @param  class-string<Command>  $command
     * @param  string  $recordId
     * @param  string  $confirm
     * @param  string  $notice
     * @return static
     */
    public function withDelete(string $command, string $recordId, string $confirm, string $notice): static
    {
        return clone ($this, [
            'delete' => Option::fromValue(PageActionData::deleteThrough($command, $recordId, $confirm, $notice)),
        ]);
    }

    /**
     * The actions with the record's delete as the action given, such as one that opens a dialog; it is drawn last.
     */
    public function withDeleteAction(PageActionData $delete): static
    {
        return clone ($this, ['delete' => Option::fromValue($delete->asDangerous())]);
    }

    /**
     * The actions with one more leading action.
     */
    public function withPrimaryAction(PageActionData $action): static
    {
        return clone ($this, ['primaryActions' => [...$this->primaryActions, $action]]);
    }

    /**
     * The actions with one more at their end, which opens the form.
     *
     * @param  string  $label
     * @param  CreationFormData  $form
     * @param  Option<Icon>  $icon
     * @return static
     */
    public function withForm(string $label, CreationFormData $form, Option $icon = new None()): static
    {
        $open = PageActionData::dialog($label, $form->dialog);

        return $this->withAction($icon->map($open->withIcon(...))->getOrElse($open))->withOpenedForm($form);
    }

    /**
     * The actions with one more leading action, which opens the form.
     */
    public function withPrimaryForm(string $label, CreationFormData $form): static
    {
        return $this->withPrimaryAction(PageActionData::dialog($label, $form->dialog))->withOpenedForm($form);
    }

    /**
     * The actions with a form one of them opens.
     */
    private function withOpenedForm(CreationFormData $form): static
    {
        return clone ($this, ['forms' => [...$this->forms, $form]]);
    }
}
