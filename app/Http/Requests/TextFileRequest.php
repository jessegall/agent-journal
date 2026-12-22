<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Names the written text a picture or file belongs to.
 */
#[Scoped]
class TextFileRequest extends FormRequest
{
    /**
     * A file that is only read comes without input.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The text the address names; not found when it is gone or is somebody else's draft.
     */
    final public function text(): RootModel&WrittenText
    {
        $reference = new RecordReference((string) $this->route('type'), (string) $this->route('record'));

        foreach ($this->container->make(RecordTypeRegistry::class)->findShownRecord($reference) as $record) {
            if ($record instanceof WrittenText) {
                return $record;
            }
        }

        throw new NotFoundHttpException();
    }

    /**
     * The folder of the file among those of the text.
     */
    final public function folder(): string
    {
        return (string) $this->route('folder');
    }

    /**
     * The name of the file.
     */
    final public function name(): string
    {
        return (string) $this->route('name');
    }
}
