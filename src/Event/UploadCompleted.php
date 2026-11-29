<?php

declare(strict_types=1);

namespace Spline\Tus\Event;

use Spline\Tus\UploadCache;

/**
 * Dispatched once an upload has received all of its bytes, passed any
 * checksum and MIME validation, and its metadata container has been removed.
 * `$path` points at the finished file inside the upload directory, under the
 * name it was uploaded as: the server never renames it. `$mimeType` is sniffed
 * from the file's contents (null when it cannot be read); use it to pick the
 * final name and extension when moving the file.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class UploadCompleted extends UploadEvent
{
    public function __construct(
        string $fileName,
        string $path,
        public readonly UploadCache $cache,
        public readonly ?string $mimeType = null,
    ) {
        parent::__construct($fileName, $path);
    }
}
