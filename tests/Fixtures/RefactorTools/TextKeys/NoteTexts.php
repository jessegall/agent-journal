<?php

declare(strict_types=1);

namespace Domain\Notes\Http\Data;

final class NoteTextsData
{
    private const string EMPTY_NOTICE = 'Nothing here yet.';

    public function notice(): array
    {
        return ['label' => self::EMPTY_NOTICE];
    }

    public function title(int $count): string
    {
        return "All {$count} notes";
    }

    /**
     * @return array<string, string>
     */
    public function delete(object $logger): array
    {
        $logger->info('note is deleted');

        return [
            'confirm' => 'Delete this note?',
            'icon' => 'trash',
        ];
    }
}
