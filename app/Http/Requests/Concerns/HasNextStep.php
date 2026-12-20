<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\DialogRegistry;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * A form of a step that names the step after it: an address, or a dialog, which opens over the page the form was sent
 * from.
 */
trait HasNextStep
{
    use ParsesOptionalInput;

    /**
     * The name of the address of the next step.
     */
    public const string NEXT = 'next';

    /**
     * The name of the key of the dialog of the next step.
     */
    public const string NEXT_DIALOG = 'nextDialog';

    /**
     * Goes on to the next step; a dialog is about the record the form made, when it made one.
     *
     * @param  Option<string>|string  $recordId
     * @return RedirectResponse
     */
    public function redirectToNext(Option|string $recordId = new None()): RedirectResponse
    {
        foreach ($this->nextDialog(Option::ensure($recordId)) as $dialog) {
            return $this->container->make(PageActionResponder::class)->backWithDialog($dialog);
        }

        return $this->container->make(Redirector::class)->to($this->string(self::NEXT)->toString());
    }

    /**
     * The checks of the next step.
     *
     * @return array<string, list<string>>
     */
    protected static function nextStepRules(): array
    {
        return [
            self::NEXT => [
                'nullable',
                'required_without:'.self::NEXT_DIALOG,
                'string',
                'starts_with:/',
                'not_regex:#^//#',
                'max:1000',
            ],
            self::NEXT_DIALOG => ['nullable', 'required_without:'.self::NEXT, 'string', 'max:200'],
        ];
    }

    /**
     * The dialog of the next step; none when the next step is an address.
     *
     * @param  Option<string>  $recordId
     * @return Option<DialogReferenceData>
     */
    private function nextDialog(Option $recordId = new None()): Option
    {
        $dialogs = $this->container->make(DialogRegistry::class);
        $dialog = $this->optionalString(self::NEXT_DIALOG)->map($dialogs->findOrFail(...));

        foreach ($recordId as $id) {
            return $dialog->map(DialogReferenceData::forRecord(?, $id));
        }

        return $dialog->map(DialogReferenceData::to(...));
    }
}
