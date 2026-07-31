<?php

namespace App\Services;

use App\Models\BusinessPermit;
use App\Models\Certificate;
use App\Models\Complaint;
use App\Models\FeeCollection;
use App\Models\IncidentReport;
use App\Models\NutritionRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ForecastService
{
    public function report(User $user, int $window = 12): array
    {
        $window = in_array($window, [12, 18, 24], true) ? $window : 12;
        $end = now()->startOfMonth()->subMonth()->endOfMonth();
        $start = $end->copy()->subMonths($window - 1)->startOfMonth();
        $months = collect(range(0, $window - 1))->map(fn (int $offset) => $start->copy()->addMonths($offset));
        $forecasts = [];

        if ($user->can('analytics.cases')) {
            $forecasts['cases'] = $this->build(
                'Cases and complaints', 'Monthly intake volume', 'records',
                $this->combinedCountSeries($months, [[IncidentReport::class, 'occurred_at'], [Complaint::class, 'filed_at']]),
                $end,
            );
        }
        if ($user->can('analytics.services')) {
            $forecasts['services'] = $this->build(
                'Documents and permits', 'Monthly service demand', 'requests',
                $this->combinedCountSeries($months, [[Certificate::class, 'requested_at'], [BusinessPermit::class, 'application_date']]),
                $end,
            );
        }
        if ($user->can('analytics.treasury')) {
            $forecasts['treasury'] = $this->build(
                'Treasury collections', 'Monthly collection value', 'currency',
                $this->sumSeries($months, FeeCollection::class, 'collected_at', 'amount'),
                $end, 2,
            );
        }
        if ($user->can('analytics.health')) {
            $forecasts['health'] = $this->build(
                'Nutrition monitoring', 'Monthly measurements recorded', 'records',
                $this->countSeries($months, NutritionRecord::class, 'measured_at'),
                $end,
            );
        }

        return [
            'forecasts' => $forecasts,
            'scope' => ['from' => $start, 'to' => $end, 'window' => $window],
            'generatedAt' => now(),
        ];
    }

    private function combinedCountSeries(Collection $months, array $sources): Collection
    {
        $series = $months->mapWithKeys(fn (Carbon $month) => [$month->format('Y-m') => 0]);
        foreach ($sources as [$model, $dateField]) {
            $this->countSeries($months, $model, $dateField)->each(fn ($value, $key) => $series[$key] += $value);
        }
        return $series;
    }

    /** @param class-string<Model> $model */
    private function countSeries(Collection $months, string $model, string $dateField): Collection
    {
        $series = $months->mapWithKeys(fn (Carbon $month) => [$month->format('Y-m') => 0]);
        $records = $model::query()->whereBetween($dateField, [$months->first()->copy()->startOfMonth(), $months->last()->copy()->endOfMonth()])->get([$dateField]);
        foreach ($records as $record) $series[Carbon::parse($record->{$dateField})->format('Y-m')]++;
        return $series;
    }

    /** @param class-string<Model> $model */
    private function sumSeries(Collection $months, string $model, string $dateField, string $valueField): Collection
    {
        $series = $months->mapWithKeys(fn (Carbon $month) => [$month->format('Y-m') => 0.0]);
        $records = $model::query()->whereBetween($dateField, [$months->first()->copy()->startOfMonth(), $months->last()->copy()->endOfMonth()])->get([$dateField, $valueField]);
        foreach ($records as $record) $series[Carbon::parse($record->{$dateField})->format('Y-m')] += (float) $record->{$valueField};
        return $series;
    }

    private function build(string $title, string $subtitle, string $unit, Collection $series, Carbon $end, int $decimals = 0): array
    {
        $values = $series->values()->map(fn ($value) => round((float) $value, $decimals));
        $activeMonths = $values->filter(fn (float $value) => $value > 0)->count();
        $trend = $this->trend($values);
        $base = [
            'title' => $title, 'subtitle' => $subtitle, 'unit' => $unit,
            'history' => $series->map(fn ($value, $month) => ['label' => Carbon::createFromFormat('!Y-m', $month)->format('M y'), 'value' => round((float) $value, $decimals)])->values(),
            'activeMonths' => $activeMonths, 'requiredMonths' => 6, 'trend' => $trend,
        ];

        if ($activeMonths < 6) {
            return $base + ['status' => 'insufficient', 'confidence' => 'Unavailable', 'forecast' => collect(), 'message' => 'At least six months with recorded activity are required.'];
        }

        $count = $values->count();
        $xMean = ($count - 1) / 2;
        $yMean = $values->avg();
        $denominator = collect(range(0, $count - 1))->sum(fn (int $x) => ($x - $xMean) ** 2);
        $slope = collect(range(0, $count - 1))->sum(fn (int $x) => ($x - $xMean) * ($values[$x] - $yMean)) / max($denominator, 1);
        $intercept = $yMean - ($slope * $xMean);
        $maximum = max(1, (float) $values->max(), (float) $values->take(-3)->avg()) * 2;
        $forecast = collect(range(1, 3))->map(function (int $offset) use ($count, $slope, $intercept, $maximum, $end, $decimals) {
            $value = min($maximum, max(0, $intercept + ($slope * ($count + $offset - 1))));
            return ['label' => $end->copy()->addMonths($offset)->format('M y'), 'value' => round($value, $decimals)];
        });

        $sst = $values->sum(fn (float $value) => ($value - $yMean) ** 2);
        $sse = $values->map(fn (float $value, int $x) => ($value - ($intercept + $slope * $x)) ** 2)->sum();
        $rSquared = $sst > 0 ? max(0, min(1, 1 - ($sse / $sst))) : 0;
        $confidence = $activeMonths >= 10 && $rSquared >= .5 ? 'High' : ($activeMonths >= 6 && $rSquared >= .2 ? 'Moderate' : 'Low');

        return $base + [
            'status' => 'ready', 'confidence' => $confidence, 'fit' => round($rSquared * 100),
            'forecast' => $forecast, 'message' => 'Indicative projection based on the historical monthly trend; not a guaranteed outcome.',
        ];
    }

    private function trend(Collection $values): ?float
    {
        if ($values->count() < 6) return null;
        $previous = (float) $values->slice(-6, 3)->avg();
        $recent = (float) $values->take(-3)->avg();
        return $previous > 0 ? round((($recent - $previous) / $previous) * 100, 1) : null;
    }
}
