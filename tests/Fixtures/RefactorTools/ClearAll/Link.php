<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ClearAll;

use App\Engine\Domains\Concerns\ClearsOptions;
use App\Engine\Options\ClearableOption;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * A link that clears three columns one by one; two clears in a row are left.
 */
final class Link extends Model
{
    use ClearsOptions;

    public function unlink(): void
    {
        $this->folder->clear();
        $this->remote->clear();
        $this->machine->clear();

        $this->save();
    }

    public function forget(): void
    {
        $this->folder->clear();
        $this->remote->clear();

        $this->save();
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'folder' => ClearableOption::class,
            'remote' => ClearableOption::class,
            'machine' => ClearableOption::class,
        ];
    }
}
