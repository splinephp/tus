<?php

declare(strict_types=1);

namespace Spline\Tus\Event;

use Psr\EventDispatcher\StoppableEventInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spline\Tus\UploadCache;

/**
 * Dispatched on a creation request after validation but before anything is
 * written. A listener may {@see reject()} the upload, in which case the
 * server writes nothing and answers 403 with the given reason.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class UploadCreated extends UploadEvent implements StoppableEventInterface
{
    private ?string $rejection = null;

    public function __construct(
        string $fileName,
        string $path,
        public readonly UploadCache $cache,
        public readonly ServerRequestInterface $request,
    ) {
        parent::__construct($fileName, $path);
    }

    public function reject(string $reason = 'Upload rejected'): void
    {
        $this->rejection = $reason;
    }

    public function isRejected(): bool
    {
        return $this->rejection !== null;
    }

    public function getRejectionReason(): ?string
    {
        return $this->rejection;
    }

    public function isPropagationStopped(): bool
    {
        return $this->rejection !== null;
    }
}
