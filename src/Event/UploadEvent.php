<?php

declare(strict_types=1);

namespace Spline\Tus\Event;

/**
 * Base class for every event the server dispatches through the PSR-14
 * dispatcher passed to {@see \Spline\Tus\TusServer::setEventDispatcher()}.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
abstract class UploadEvent
{
    /**
     * @param string $fileName sanitised name of the upload inside the upload directory
     * @param string $path absolute path of the upload file in the storage backend
     */
    public function __construct(
        public readonly string $fileName,
        public readonly string $path,
    ) {}
}
