<?php

declare(strict_types=1);

namespace App\Connections\Contracts;

use Throwable;

/**
 * A call through an integration that did not go through: refused by its module, its policy changed since approval,
 * its credential waits on a refresh, or the provider's answer failed. Its message says why in the owner's words.
 */
interface IntegrationFailure extends Throwable {}
