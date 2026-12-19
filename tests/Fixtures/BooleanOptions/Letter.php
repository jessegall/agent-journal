<?php

declare(strict_types=1);

namespace Tests\Fixtures\BooleanOptions;

use App\Engine\Options\Option;

final class Letter
{
    /**
     * @var Option<bool>
     */
    public Option $isRead;

    /**
     * @param  Option<int>  $pages
     * @param  array<string, Option<bool>>  $marks
     */
    public function __construct(public Option $pages, public array $marks, public bool $isSent) {}

    /**
     * @return Option<string>
     */
    public function sender(): Option
    {
        return $this->pages->map(strval(...));
    }

    /**
     * @return Option<bool|string>
     */
    public function answer(): Option
    {
        return $this->isRead;
    }
}
