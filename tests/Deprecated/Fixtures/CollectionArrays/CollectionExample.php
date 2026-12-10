<?php

declare(strict_types=1);

namespace Tests\Fixtures\CollectionArrays;

final class CollectionExample
{
    public function examples(RecordResolver $resolver): array
    {
        $records = $resolver->many()->resolve();
        $converted = $records->toArray();
        $selected = array_filter($converted);
        $ordered = array_values($resolver->many()->resolve()->all());

        return [$selected, $ordered, array_keys($resolver->one()->resolve()->toArray())];
    }
}
