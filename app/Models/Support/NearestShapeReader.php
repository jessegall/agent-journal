<?php

declare(strict_types=1);

namespace App\Models\Support;

use App\Engine\Shell\Classifying\Dtos\NearestShape;
use Illuminate\Database\ConnectionInterface;
use PhpOption\Option;

/**
 * Reads the labelled shape nearest to a stored shape from the shell's nearest shape function in Postgres.
 */
final readonly class NearestShapeReader
{
    public function __construct(private ConnectionInterface $connection) {}

    /**
     * The labelled shape nearest to a stored shape: the shape itself when it is labelled; none when the shape is not
     * stored.
     *
     * @return Option<NearestShape>
     */
    public function nearestTo(string $shape): Option
    {
        $record = $this->connection->selectOne('select * from shell_nearest_shape(?)', [$shape]);

        return Option::fromValue($record)->map(NearestShape::fromRecord(...));
    }
}
