<?php

declare(strict_types=1);

namespace Tests\Fixtures\PrivateSteps;

use App\Engine\Domains\RootModel;
use Override;
use Spatie\LaravelData\Resource;

final class Wardrobe extends RootModel
{
    public static function create(CupboardData $data): self
    {
        $wardrobe = new self();
        self::assertFree($data->title);
        $wardrobe->folder = self::folderOf($data->title);
        $wardrobe->take($data);
        $wardrobe->close();
        $wardrobe->save();

        return $wardrobe;
    }

    public function updateWith(CupboardData $data): void
    {
        $this->take($data);
        $this->close();
        $this->save();
        $this->announce();
    }

    private function take(CupboardData $data): void
    {
        $this->fillFromData($data);
    }

    private static function assertFree(string $title): void
    {
        if (self::query()->where('title', $title)->exists()) {
            throw new WardrobeRefused($title);
        }
    }

    private static function folderOf(string $title): string
    {
        return "wardrobes/{$title}";
    }

    private function announce(): void
    {
        $this->raise(new WardrobeChanged($this->id));
    }

    private function close(): void
    {
        $this->is_open = false;
    }

    #[Override]
    public function asResource(): Resource
    {
        return WardrobeResource::from($this);
    }
}
