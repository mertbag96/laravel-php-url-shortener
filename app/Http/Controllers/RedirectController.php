<?php

namespace App\Http\Controllers;

use App\Models\Link;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RedirectController extends Controller
{
    /**
     * Redirect a short link to its target URL and record the click.
     */
    public function __invoke(Request $request, string $slug): RedirectResponse
    {
        $link = Link::query()
            ->select(['id', 'url'])
            ->where('slug', $slug)
            ->firstOrFail();

        $link->clicks()->create([
            'referrer_host' => $this->referrerHost($request->headers->get('referer')),
            'user_agent' => $this->userAgent($request->userAgent()),
        ]);

        return redirect()->away($link->url);
    }

    private function referrerHost(?string $referrer): ?string
    {
        if ($referrer === null || $referrer === '') {
            return null;
        }

        $host = parse_url($referrer, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? strtolower($host) : null;
    }

    private function userAgent(?string $userAgent): ?string
    {
        return $userAgent === null || $userAgent === '' ? null : mb_substr($userAgent, 0, 512);
    }
}
