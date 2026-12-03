<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Support;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Events\Dispatcher;
use Psr\Log\LoggerInterface;
use Thehouseofel\Holidays\Domain\Contracts\Clock;
use Thehouseofel\Holidays\Domain\Objects\SundayHolidayWarning;
use Thehouseofel\Holidays\Infrastructure\Events\SundayHolidaysDetected;

/**
 * Notifica (log + evento) los festivos en domingo sin yearException.
 */
class SundayWarningReporter
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly Dispatcher $events,
        private readonly CacheRepository $cache,
        private readonly Clock $clock,
        private readonly bool $enabled = true,
        private readonly bool $reportOnRead = true,
        private readonly string $cachePrefix = 'holidays',
    ) {
    }

    /**
     * @param SundayHolidayWarning[] $warnings
     */
    public function report(array $warnings, string $context): void
    {
        if (!$this->enabled || $warnings === []) {
            return;
        }

        foreach ($warnings as $warning) {
            $this->logger->warning('[holidays] ' . $warning->message(), $warning->toArray() + ['context' => $context]);
        }

        $this->events->dispatch(new SundayHolidaysDetected($warnings, $context));
    }

    /**
     * Versión para el momento de lectura (driver 'config'): ignora años pasados y
     * notifica cada aviso como máximo una vez al día.
     *
     * @param SundayHolidayWarning[] $warnings
     */
    public function reportOnRead(array $warnings): void
    {
        if (!$this->enabled || !$this->reportOnRead || $warnings === []) {
            return;
        }

        $today = $this->clock->now();
        $currentYear = (int) $today->format('Y');

        $pending = array_values(array_filter($warnings, function (SundayHolidayWarning $warning) use ($currentYear, $today) {
            if ($warning->year < $currentYear) {
                return false;
            }

            $key = sprintf('%s:warned:%s:%s', $this->cachePrefix, $today->format('Y-m-d'), $warning->id());

            return $this->cache->add($key, true, 60 * 60 * 24);
        }));

        $this->report($pending, 'read');
    }
}
