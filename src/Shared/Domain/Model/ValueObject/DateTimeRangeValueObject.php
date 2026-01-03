<?php
declare(strict_types=1);

namespace App\Shared\Domain\Model\ValueObject;

abstract class DateTimeRangeValueObject implements ValueObject
{
    final private function __construct(
        private readonly DateTimeValueObject $start,
        private readonly DateTimeValueObject $end
    ) {
        $this->assertStartIsBeforeEnd();
    }

    public static function from(DateTimeValueObject $start, DateTimeValueObject $end): static
    {
        return new static($start, $end);
    }

    private function assertStartIsBeforeEnd(): void
    {
        if ($this->start->isAfter($this->end)) {
            throw new \InvalidArgumentException('Start date must be before end date');
        }
    }

    public function duration(): \DateInterval
    {
        return $this->start->value()->diff($this->end->value());
    }

    public function contains(DateTimeValueObject $date): bool
    {
        return !$date->isBefore($this->start) && !$date->isAfter($this->end);
    }

    public function start(): DateTimeValueObject
    {
        return $this->start;
    }

    public function end(): DateTimeValueObject
    {
        return $this->end;
    }
}
