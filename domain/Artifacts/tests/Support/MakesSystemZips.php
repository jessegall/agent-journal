<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use Illuminate\Support\Facades\File;
use ZipArchive;

/**
 * Zips of a small design system that is made up, whole or with something wrong in it.
 */
trait MakesSystemZips
{
    /**
     * The files of the made-up design system, by their names.
     *
     * @return array<string, string>
     */
    private function systemFiles(): array
    {
        return [
            'README.md' => "# Spoke\n\n- One button leads.\n- Blue is for what you do next.\n",
            'tokens.json' => json_encode([
                'name' => 'Spoke',
                'color' => [
                    'themes' => [['id' => 'light'], ['id' => 'dark']],
                    'tokens' => [
                        [
                            'name' => 'blue',
                            'value' => [
                                'light' => '#2f6cc9',
                                'dark' => '#82b1f5',
                            ],
                        ],
                    ],
                ],
                'type' => ['families' => ['sans' => 'system-ui, sans-serif']],
                'textSize' => ['tokens' => [['name' => 'text-body', 'value' => '14px']]],
            ], JSON_THROW_ON_ERROR),
            'components/bundle.css' => '.spoke-button{color:var(--blue)}',
            'components/bundle.js' => 'window.Spoke = 1;',
            'components/Button/README.md' => 'Button books a repair.',
            'components/Button/preview.html' => "<!-- @dsCard height=240 -->\n<button class=\"spoke-button\">Book it</button>",
            'basics.html' => '<h1>Basics</h1>',
        ];
    }

    /**
     * The path of a zip of the files; each may be changed before the zip is closed.
     *
     * @param  array<string, string>  $files
     * @param  (callable(ZipArchive): void)|null  $change
     * @return string
     */
    private function zipOf(array $files, callable|null $change = null): string
    {
        $path = sys_get_temp_dir().'/system-'.bin2hex(random_bytes(6)).'.zip';
        $zip = new ZipArchive();

        $zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL);

        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }

        if ($change !== null) {
            $change($zip);
        }

        $zip->close();

        $this->beforeApplicationDestroyed(static fn (): bool => File::delete($path));

        return $path;
    }
}
