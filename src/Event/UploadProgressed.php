<?php

declare(strict_types=1);

namespace Spline\Tus\Event;

use Spline\Tus\UploadCache;

/**
 * Dispatched after a request appended bytes to an upload. `$offset` is the
 * new size of the upload file.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class UploadProgressed extends UploadEvent
{
    public function __construct(
        string $fileName,
        string $path,
        public readonly UploadCache $cache,
        public readonly int $offset,
    ) {
        parent::__construct($fileName, $path);
    }
}
