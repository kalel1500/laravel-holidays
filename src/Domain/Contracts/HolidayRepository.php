<?php

namespace Thehouseofel\Holidays\Domain\Contracts;

interface HolidayRepository
{
    public function searchByYear(int $year): array;
}