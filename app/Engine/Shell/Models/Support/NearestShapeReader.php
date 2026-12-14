<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models\Support;

use App\Engine\Shell\Classifying\ClassificationConnectionResolver;
use App\Engine\Shell\Classifying\Dtos\NearestShape;
use PhpOption\Option;

/**
 * Reads the labelled shape nearest to a stored shape from the shell's classification database.
 */
final readonly class NearestShapeReader
{
    public function __construct(private ClassificationConnectionResolver $connections) {}

    /**
     * The labelled shape nearest to a stored shape: the shape itself when it is labelled; none when the shape is not
     * stored.
     *
     * @param  string  $shape
     * @return Option<NearestShape>
     */
    public function nearestTo(string $shape): Option
    {
        $connection = $this->connections->connection();
        $record = $connection->selectOne('select * from shell_nearest_shape(?)', [$shape]);

        return Option::fromValue($record)->map(NearestShape::fromRecord(...));
    }
}
