<?php

declare(strict_types=1);

namespace App\Installation;

use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;

/**
 * @deprecated
 */
final readonly class FactoryResetStorage
{
    public FilePath $request;

    public FilePath $restoration;

    public function __construct(
        #[Config('journal.installation.factory_reset')]
        string $request,
        #[Config('journal.installation.factory_reset_account')]
        string $restoration,
    ) {
        $this->request = FilePath::in(RootFolder::Project, $request);
        $this->restoration = FilePath::in(RootFolder::Project, $restoration);
    }
}
