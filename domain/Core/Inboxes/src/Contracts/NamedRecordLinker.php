<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Mentions;
use Illuminate\Container\Attributes\Bind;

/**
 * Links the records a text names to the records the text belongs to.
 */
#[Bind(Mentions\NamedRecordLinker::class)]
interface NamedRecordLinker
{
    /**
     * Links each record the text names to each of the given ones, once and never to itself. The link goes from the named
     * record, as the one from an inbox names what its conversation is about.
     *
     * @param  string  $text
     * @param  non-empty-list<RecordReference>  $holders  the records the text belongs to
     * @return void
     */
    public function linkNamedIn(string $text, array $holders): void;
}
