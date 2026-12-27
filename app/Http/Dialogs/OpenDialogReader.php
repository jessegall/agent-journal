<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Dialogs\Data\OpenedAsData;
use App\Http\Requests\DialogRequest;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Inertia\OptionalProp;
use Inertia\Support\Header;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the dialog the request names, as one value of the page it is open over.
 */
final readonly class OpenDialogReader
{
    /**
     * The name of the value on every page.
     */
    public const string VALUE_NAME = 'dialog';

    public function __construct(
        private DialogRequest $request,
        private DialogRegistry $dialogs,
        private Gate $gate,
        private ReflectorFactory $reflectors,
        private Container $app,
    ) {}

    /**
     * The values of the open dialog by their names, each read only when the request names it; none for a request that
     * names no dialog.
     *
     * @return Option<array<string, mixed>>
     */
    public function read(): Option
    {
        foreach ($this->request->dialogKey() as $key) {
            $openedAs = OpenedAsData::from([
                'key' => $key,
                'recordId' => $this->request->findRecordId(),
            ]);

            $dialog = $this->dialogs->findOrFail($key);

            $this->authorize($dialog);

            $values = $this->made($dialog)->content()->toArray();

            return Option::fromValue([
                'openedAs' => $openedAs,
                ...$this->withoutUnasked($values),
            ]);
        }

        return new None();
    }

    /**
     * Refuses a dialog whose policy does not allow the viewer to use its record, as one that is not found.
     *
     * @param  class-string<PageDialog>  $dialog
     * @return void
     */
    private function authorize(string $dialog): void
    {
        foreach ($this->reflectors->make($dialog)->attributes(Policy::class) as $policy) {
            $subject = $this->subjectOf($policy);

            abort_unless($this->gate->allows($policy->ability, $subject), 404);
        }
    }

    /**
     * What the policy decides about: the class for making a record, or else the record the dialog is opened for.
     *
     * @param  Policy  $policy
     * @return Model|class-string<Model>
     */
    private function subjectOf(Policy $policy): Model|string
    {
        if ($policy->ability->is(Authorize::Create)) {
            return $policy->model;
        }

        return $policy->recordWith($this->request->recordId())->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The dialog, with the values and services it names.
     *
     * @param  class-string<PageDialog>  $dialog
     * @return PageDialog
     */
    private function made(string $dialog): PageDialog
    {
        if ($this->reflectors->isSubclassOf($dialog, DialogObject::class)) {
            return $dialog::from();
        }

        return $this->app->make($dialog);
    }

    /**
     * The values without those that are read only when they are requested by name, as an opening reads the whole dialog.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function withoutUnasked(array $values): array
    {
        if ($this->request->header(Header::PARTIAL_ONLY) !== self::VALUE_NAME) {
            return $values;
        }

        return array_filter($values, self::isReadAtOnce(...));
    }

    /**
     * Whether the value is read with the dialog itself, without being requested by its name.
     */
    private static function isReadAtOnce(mixed $value): bool
    {
        return ! $value instanceof OptionalProp;
    }
}
