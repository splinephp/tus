<?php

declare(strict_types=1);

namespace Spline\Tus\Tests\Unit\Tus;

use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Minimal PSR-14 dispatcher for tests: records every event and runs
 * listeners registered per event class.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class RecordingDispatcher implements EventDispatcherInterface
{
    /** @var list<object> */
    public array $events = [];

    /** @var array<class-string, list<callable>> */
    private array $listeners = [];

    public function on(string $class, callable $listener): void
    {
        $this->listeners[$class][] = $listener;
    }

    public function dispatch(object $event): object
    {
        $this->events[] = $event;
        foreach ($this->listeners[$event::class] ?? [] as $listener) {
            $listener($event);
        }

        return $event;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return list<T>
     */
    public function of(string $class): array
    {
        return array_values(array_filter($this->events, fn(object $e) => $e instanceof $class));
    }
}
