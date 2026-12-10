<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Support\Data\RecordIdentity;

/**
 * A saved script template changed: the templates list shows it again.
 *
 * @deprecated
 */
final readonly class ScriptTemplateChanged implements ClientUpdate, ListSubjectFact, ScriptTemplateEvent
{
    public function __construct(public RecordIdentity $template) {}

    /**
     * The templates list; shipped examples never change, so they need no event.
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::Templates);
    }
}
