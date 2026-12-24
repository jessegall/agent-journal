<?php

declare(strict_types=1);

namespace App\Http\Health;

use App\Engine\Health\Commands\IgnoreHealthAlert\IgnoreHealthAlertCommand;
use App\Engine\Health\Commands\ResumeHealthAlert\ResumeHealthAlertCommand;
use App\Engine\Health\Models\HealthAlert;
use App\Http\Actions\ReaderActionAddress;

/**
 * Where the buttons of an alert on the journal's health post to.
 */
final readonly class HealthActionAddress
{
    /**
     * Where an alert is kept quiet for an hour.
     */
    public static function ignore(HealthAlert $alert): string
    {
        return ReaderActionAddress::of(IgnoreHealthAlertCommand::class, $alert->id, ReaderActionAddress::QUIET);
    }

    /**
     * Where that hour is ended.
     */
    public static function resume(HealthAlert $alert): string
    {
        return ReaderActionAddress::of(ResumeHealthAlertCommand::class, $alert->id, ReaderActionAddress::QUIET);
    }
}
