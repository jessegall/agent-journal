<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelQueryOwnership\Http;

use Illuminate\Support\Facades\Cache as Store;
use Tests\Fixtures\ModelQueryOwnership\Note as Entry;

/**
 * A controller that starts a query through a model imported under another name, and calls a static method of a class
 * that is no model and a named constructor of the model, which the rule leaves alone.
 */
final class NoteController
{
    public function show(string $id): Entry|null
    {
        Store::get($id);
        Entry::write($id);

        return Entry::query()->find($id);
    }
}
