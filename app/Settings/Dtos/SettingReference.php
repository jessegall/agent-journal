<?php

declare(strict_types=1);

namespace App\Settings\Dtos;

use App\Settings\Exceptions\SettingReferenceInvalid;
use App\Settings\SettingKey;
use Spatie\LaravelData\Dto;

/**
 * The address of one setting: its owner and its key there. A well-formed address grants nothing; the handler checks
 * who may change it and that it is registered.
 */
final class SettingReference extends Dto
{
    /**
     * @throws SettingReferenceInvalid
     */
    public function __construct(public readonly string $owner, public readonly string $key)
    {
        SettingKey::assertValidAddress($owner, $key);
    }
}
