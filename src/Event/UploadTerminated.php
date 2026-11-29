<?php

declare(strict_types=1);

namespace Spline\Tus\Event;

use Spline\Tus\UploadCache;

/**
 * Dispatched after a DELETE request removed an upload and its container.
 * `$cache` is null when only a stray file without container was removed.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class UploadTerminated extends UploadEvent
{
    public function __construct(
        string $fileName,
        string $path,
        public readonly ?UploadCache $cache,
    ) {
        parent::__construct($fileName, $path);
    }
}
