<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelDocuments;

use App\Engine\Options\ClearableOption;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * A model whose moments may be empty.
 */
final class ClearableMomentModel extends Model
{
    protected $table = 'users';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'created_at' => ClearableOption::class.':datetime',
            'updated_at' => ClearableOption::class.':immutable_datetime',
        ];
    }
}
