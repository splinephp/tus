<?php

declare(strict_types=1);

namespace Spline\Tus;

/**
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class Checksum
{
    public function __construct(
        public readonly string $algorithm,
        public readonly string $value,
    ) {}
}
