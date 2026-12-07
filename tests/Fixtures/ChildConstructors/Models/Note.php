<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildConstructors\Models;

use App\Support\Eloquent\Contracts\RootModel;
use Illuminate\Database\Eloquent\Model;
use Tests\Fixtures\ChildConstructors\Models\Concerns\Api\NoteLinesApi;

/**
 * A root model, made anywhere, which makes its lines through its generated relation API.
 */
final class Note extends Model implements RootModel
{
    use NoteLinesApi;

    public static function write(string $text): self
    {
        $note = new self();
        $note->setAttribute('text', $text);
        $note->save();

        return $note;
    }
}
