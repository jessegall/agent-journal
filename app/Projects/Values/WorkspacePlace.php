<?php

declare(strict_types=1);

namespace App\Projects\Values;

use App\Projects\Data\ProjectLocationData;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;

final readonly class WorkspacePlace
{
    public const string ULID_PATTERN = '(?i:[0-7][0-9A-HJKMNP-TV-Z]{25})';

    public function __construct(
        public ProjectSourceType $sourceType,
        public string $sourceId,
        public WorkspaceMode $mode,
    ) {}

    public static function fromKey(string $key): self
    {
        [$type, $id, $mode] = explode(':', $key, 3);

        return new self(ProjectSourceType::from($type), strtolower($id), WorkspaceMode::from($mode));
    }

    public static function ofLocation(ProjectLocationData $location, WorkspaceMode $mode): self
    {
        return new self($location->sourceType, $location->sourceId, $mode);
    }

    public static function validationRule(): string
    {
        $types = implode('|', array_column(ProjectSourceType::cases(), 'value'));
        $modes = implode('|', array_column(WorkspaceMode::cases(), 'value'));

        return 'regex:/\A(?:'.$types.'):'.self::ULID_PATTERN.':(?:'.$modes.')\z/';
    }

    public function key(): string
    {
        return "{$this->sourceType->value}:{$this->sourceId}:{$this->mode->value}";
    }
}
