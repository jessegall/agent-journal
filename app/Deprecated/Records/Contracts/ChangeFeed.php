<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

use App\Deprecated\Records\Dtos\RecordChange;
use Carbon\CarbonImmutable;

/**
 * Every subject's changes in one window: core and each domain register the source of their own subject.
 *
 * @deprecated
 */
interface ChangeFeed
{
    /**
     * @param  class-string<ChangeSource>  $source
     */
    public function register(string $source): void;

    /**
     * Every registered source's changes in the window, newest first.
     *
     * @return list<RecordChange>
     */
    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array;
}
