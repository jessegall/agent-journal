<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Component\Component;
use App\Http\Components\Dialog\LayoutDialog;
use App\Http\Components\Dialog\LayoutDialogData;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\List\EmptyListState;
use App\Http\Components\Menu\LayoutMenu;

/**
 * What every page of the app builds the same way: a creation dialog, written by hand or with an agent, and the empty
 * state of a list whose filters match nothing. Each subject's page extends it, and each page extends its subject's.
 */
abstract readonly class Page
{
    /**
     * A dialog that creates a record: its opener, its form and fields, and a send button; when an agent can draft
     * the record, the dialog offers both ways.
     *
     * @param  list<Component>  $fields
     */
    protected function creationDialog(
        CreationDialog $creation,
        LayoutAction|LayoutMenu $opener,
        LayoutFormData $form,
        array $fields,
    ): LayoutDialog {
        $dialog = LayoutDialogData::build()
            ->title($creation->title)
            ->confirmation($creation->confirmation)
            ->guidedNoun($creation->guidedNoun)
            ->ways($creation->ways())
            ->finish();

        return LayoutDialog::build()
            ->key($creation->key)
            ->dialog($dialog)
            ->opener($opener)
            ->sheet(
                $form,
                $fields,
                [LayoutAction::build()
                    ->key('send')
                    ->label($creation->sendLabel)
                    ->action(LayoutActionData::build()->submits(true)->finish())
                    ->style(ActionStyle::Primary)
                    ->finish()],
            )
            ->finish();
    }

    /**
     * The empty state of a list whose filters match nothing, with the action that clears them.
     *
     * @param  array<string, string>  $cleared  each filter and the value that clears it
     */
    protected function nothingMatches(string $message, string $clearLabel, array $cleared): EmptyListState
    {
        return EmptyListState::build()
            ->title($message)
            ->actions(
                [LayoutAction::build()
                    ->key('clear')
                    ->label($clearLabel)
                    ->action(LayoutActionData::build()->query($cleared)->finish())
                    ->finish()],
            )
            ->finish();
    }
}
