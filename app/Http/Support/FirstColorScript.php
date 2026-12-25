<?php

declare(strict_types=1);

namespace App\Http\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;

/**
 * The few lines a page starts with, which choose light or dark before anything is drawn: the colour scheme the browser
 * keeps, or that of its system.
 */
final readonly class FirstColorScript
{
    public function __construct(private Filesystem $files, private Application $app) {}

    /**
     * The lines as they stand in the page.
     */
    public function text(): string
    {
        return $this->files->get($this->app->resourcePath('views/first-colors.js'));
    }

    /**
     * The source that lets the policy of a page run these lines and no others.
     */
    public function policySource(): string
    {
        $digest = base64_encode(hash('sha256', $this->text(), binary: true));

        return "'sha256-{$digest}'";
    }
}
