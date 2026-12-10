<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use App\Http\Requests\DataFormRequest;
use App\Http\Requests\Web\Concerns\ParsesRouteNumber;
use Domain\Documents\Dtos\DraftEdit;
use Domain\Documents\Dtos\DraftTarget;
use Illuminate\Container\Attributes\Scoped;

/**
 * An editor action on a document page: the document from the route, and for a save or close the token, the version
 * the editor holds and its text.
 *
 * @extends DataFormRequest<DraftEdit>
 *
 * @deprecated
 */
#[Scoped]
final class DraftPageRequest extends DataFormRequest
{
    use ParsesRouteNumber;

    /**
     * The document's number as the text a command takes a document reference in.
     */
    public function documentReference(): string
    {
        return (string) $this->routeNumber('document');
    }

    /**
     * The draft the editor acts on: the route's document with the token and version the editor holds.
     */
    public function target(): DraftTarget
    {
        return $this->toData()->target($this->documentReference());
    }

    protected function dataClass(): string
    {
        return DraftEdit::class;
    }
}
