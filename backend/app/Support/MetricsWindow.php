<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * The time window ("last N hours") used by the dashboard endpoints.
 */
final readonly class MetricsWindow
{
    public const int DefaultHours = 24;

    public const int MaxHours = 24 * 30;

    public CarbonImmutable $since;

    public function __construct(public int $hours, public CarbonImmutable $until)
    {
        $this->since = $until->subHours($hours);
    }

    /**
     * Build the window ending now from the "hours" query parameter.
     */
    public static function fromRequest(Request $request): self
    {
        $validated = $request->validate([
            'hours' => ['nullable', 'integer', 'min:1', 'max:'.self::MaxHours],
        ]);

        return new self((int) ($validated['hours'] ?? self::DefaultHours), CarbonImmutable::now());
    }

    /**
     * The same-length window immediately before this one.
     */
    public function previous(): self
    {
        return new self($this->hours, $this->since);
    }

    /**
     * Bucket size used by the timeline chart, aiming for roughly 12–48 bars.
     */
    public function bucketMinutes(): int
    {
        return match (true) {
            $this->hours <= 1 => 5,
            $this->hours <= 6 => 15,
            $this->hours <= 48 => 60,
            $this->hours <= 24 * 7 => 360,
            default => 1440,
        };
    }
}
