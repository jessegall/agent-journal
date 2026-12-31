<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Dialogs\OpenDialogReader;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Str;
use Inertia\ResponseFactory;
use Override;

/**
 * The answer to a page's action: back to the page, with a notice the frame shows as a toast.
 */
#[Scoped]
final readonly class PageActionResponder implements Contracts\PageActionResponder
{
    /**
     * The flash key the frame shows as a toast.
     */
    private const string NOTICE = 'notice';

    /**
     * The flash key of the action that stands beside the notice.
     */
    private const string NOTICE_ACTION = 'noticeAction';

    /**
     * The flash key of the reference of the record a form goes on with.
     */
    private const string CREATED = 'created';

    public function __construct(
        private Redirector $redirect,
        private ResponseFactory $inertia,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function back(): RedirectResponse
    {
        return $this->redirect->back();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function backWithValue(string $name, mixed $value): RedirectResponse
    {
        $this->inertia->flash($name, $value);

        return $this->back();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function backWithNotice(Option|string $notice): RedirectResponse
    {
        $this->flash($notice);

        return $this->redirect->back();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function backWithCreated(string $reference, Option|string $notice): RedirectResponse
    {
        $this->inertia->flash(self::CREATED, $reference);

        return $this->backWithNotice($notice);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function afterDelete(string $recordId, Option|string $notice): RedirectResponse
    {
        $previous = $this->redirect->getUrlGenerator()->previousPath();
        $record = "/{$recordId}";

        if (! Str::contains($previous, $record)) {
            return $this->backWithNotice($notice);
        }

        $list = Str::before($previous, $record);

        return $this->redirectWithNotice($list, $notice);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function redirectWithNotice(string $address, Option|string $notice): RedirectResponse
    {
        $this->flash($notice);

        return $this->redirect->to($address);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function backWithDialog(DialogReferenceData $dialog, array $values = []): RedirectResponse
    {
        $this->flashDialog($dialog, $values);

        return $this->redirect->back();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function redirectWithDialog(string $address, DialogReferenceData $dialog): RedirectResponse
    {
        $this->flashDialog($dialog);

        return $this->redirect->to($address);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offer(PageActionData $action): void
    {
        $this->inertia->flash(self::NOTICE_ACTION, $action->toArray());
    }

    /**
     * Opens the dialog over the next page, read with the values.
     *
     * @param  DialogReferenceData  $dialog
     * @param  array<string, string>  $values
     * @return void
     */
    private function flashDialog(DialogReferenceData $dialog, array $values = []): void
    {
        $this->inertia->flash(OpenDialogReader::VALUE_NAME, [
            ...$dialog->toArray(),
            'values' => $values,
        ]);
    }

    /**
     * Shows the notice on the next page, when there is one.
     *
     * @param  Option<string>|string  $notice
     */
    private function flash(Option|string $notice): void
    {
        foreach (Option::ensure($notice) as $shown) {
            $this->inertia->flash(self::NOTICE, $shown);
            $this->inertia->flash(__('core.responses.page_action_responder.notice_id'), (string) Str::ulid());
        }
    }
}
