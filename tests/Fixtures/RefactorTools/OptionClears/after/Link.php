<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionClears;

use App\Engine\Options\ClearableOption;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * A link that writes null to its Option columns; a plain column set to null is left.
 */
final class Link extends Model
{
    public function unlink(): void
    {
        $this->folder->clear();
        $this->remote->clear();
        $this->note = null;

        $this->save();
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'folder' => ClearableOption::class,
            'remote' => ClearableOption::asCast(LinkRemote::class),
        ];
    }
}
