<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLinkRequest;
use App\Http\Requests\UpdateLinkRequest;
use App\Models\Link;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class LinkController extends Controller
{
    public function index(): Response
    {
        $links = Link::query()
            ->withCount('clicks')
            ->latest()
            ->latest('id')
            ->paginate(10);

        return Inertia::render('links/index', [
            'links' => [
                'data' => $links->getCollection()->map(fn (Link $link) => $link->toItem())->all(),
                'current_page' => $links->currentPage(),
                'last_page' => $links->lastPage(),
                'per_page' => $links->perPage(),
                'total' => $links->total(),
            ],
        ]);
    }

    public function store(StoreLinkRequest $request): RedirectResponse
    {
        Link::create([
            'url' => $request->string('url')->toString(),
            'slug' => $request->filled('slug')
                ? $request->string('slug')->toString()
                : Link::generateUniqueSlug(),
        ]);

        Inertia::flash('success', 'Short link created.');

        return to_route('links.index');
    }

    public function edit(Link $link): Response
    {
        return Inertia::render('links/edit', [
            'link' => [
                'id' => $link->id,
                'slug' => $link->slug,
                'url' => $link->url,
                'short_url' => $link->shortUrl(),
            ],
        ]);
    }

    public function update(UpdateLinkRequest $request, Link $link): RedirectResponse
    {
        $link->update([
            'url' => $request->string('url')->toString(),
            'slug' => $request->string('slug')->toString(),
        ]);

        Inertia::flash('success', 'Short link updated.');

        return to_route('links.index');
    }

    public function destroy(Link $link): RedirectResponse
    {
        $link->delete();

        Inertia::flash('success', 'Short link deleted.');

        return to_route('links.index');
    }

    public function stats(Link $link): Response
    {
        $link->loadCount('clicks');

        $start = Carbon::now('UTC')->startOfDay()->subDays(6);

        /** @var array<string, int> $clicksPerDay */
        $clicksPerDay = $link->clicks()
            ->where('created_at', '>=', $start)
            ->selectRaw('date(created_at) as day, count(*) as clicks')
            ->groupBy('day')
            ->pluck('clicks', 'day')
            ->all();

        $daily = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $start->copy()->addDays($i)->toDateString();
            $daily[] = ['date' => $date, 'clicks' => (int) ($clicksPerDay[$date] ?? 0)];
        }

        $topReferrers = $link->clicks()
            ->selectRaw('referrer_host as host, count(*) as clicks')
            ->groupBy('referrer_host')
            ->orderByDesc('clicks')
            ->orderBy('referrer_host')
            ->limit(5)
            ->toBase()
            ->get()
            ->map(fn (object $row) => [
                'host' => $row->host,
                'clicks' => (int) $row->clicks,
            ])
            ->all();

        return Inertia::render('links/stats', [
            'link' => $link->toItem(),
            'daily' => $daily,
            'top_referrers' => $topReferrers,
        ]);
    }
}
