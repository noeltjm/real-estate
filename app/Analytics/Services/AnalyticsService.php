<?php

namespace App\Analytics\Services;

use App\Analytics\Models\PageVisit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    /** @return array<string, mixed> */
    public function overview(int $trendDays = 14): array
    {
        $today = Carbon::today();

        return [
            'totals' => [
                'hits' => PageVisit::count(),
                'property_views' => PageVisit::whereNotNull('property_id')->count(),
                'unique_visitors' => PageVisit::distinct('ip')->count('ip'),
                'hits_today' => PageVisit::whereDate('created_at', $today)->count(),
            ],
            'trend' => $this->trend($trendDays),
            'top_properties' => $this->topProperties(),
            'top_pages' => $this->topPages(),
        ];
    }

    /**
     * Daily hit counts for the last N days (zero-filled).
     *
     * @return list<array{date: string, label: string, hits: int}>
     */
    private function trend(int $days): array
    {
        $from = Carbon::today()->subDays($days - 1);

        $counts = PageVisit::query()
            ->where('created_at', '>=', $from)
            ->groupBy('d')
            ->orderBy('d')
            ->pluck(DB::raw('count(*) as c'), DB::raw('date(created_at) as d'))
            ->all();

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $from->copy()->addDays($i);
            $key = $day->toDateString();
            $series[] = [
                'date' => $key,
                'label' => $day->format('d M'),
                'hits' => (int) ($counts[$key] ?? 0),
            ];
        }

        return $series;
    }

    /** @return list<array{id: int, title: string, views: int}> */
    private function topProperties(int $limit = 8): array
    {
        return PageVisit::query()
            ->whereNotNull('property_id')
            ->join('properties', 'properties.id', '=', 'page_visits.property_id')
            ->groupBy('properties.id', 'properties.title')
            ->orderByDesc(DB::raw('count(*)'))
            ->limit($limit)
            ->get([
                'properties.id as id',
                'properties.title as title',
                DB::raw('count(*) as views'),
            ])
            ->map(fn ($r) => ['id' => (int) $r->id, 'title' => $r->title, 'views' => (int) $r->views])
            ->all();
    }

    /** @return list<array{path: string, hits: int}> */
    private function topPages(int $limit = 8): array
    {
        return PageVisit::query()
            ->groupBy('path')
            ->orderByDesc(DB::raw('count(*)'))
            ->limit($limit)
            ->get(['path', DB::raw('count(*) as hits')])
            ->map(fn ($r) => ['path' => $r->path, 'hits' => (int) $r->hits])
            ->all();
    }
}
