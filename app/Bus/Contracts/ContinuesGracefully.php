<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

/**
 * A command handler for which a missing record is no fault: when one of the records it must find is not there, its
 * handle() is not called, the command answers nothing and the skip is logged. Any other handler refuses.
 */
interface ContinuesGracefully {}
