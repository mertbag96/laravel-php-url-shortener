<?php

use App\Models\Click;
use App\Models\Link;

test('a short link redirects and records a click', function () {
    $link = Link::factory()->create(['slug' => 'docs', 'url' => 'https://laravel.com/docs']);

    $this->get('/docs', [
        'Referer' => 'https://News.YCombinator.com/item?id=1',
        'User-Agent' => 'TestAgent/1.0',
    ])->assertStatus(302)->assertRedirect('https://laravel.com/docs');

    expect(Click::sole())
        ->link_id->toBe($link->id)
        ->referrer_host->toBe('news.ycombinator.com')
        ->user_agent->toBe('TestAgent/1.0')
        ->created_at->not->toBeNull();
});

test('missing or invalid referrers are stored as null', function (?string $referrer) {
    Link::factory()->create(['slug' => 'docs']);

    $this->get('/docs', $referrer === null ? [] : ['Referer' => $referrer]);

    expect(Click::sole()->referrer_host)->toBeNull();
})->with([
    'missing' => [null],
    'empty' => [''],
    'no host' => ['not-a-url'],
]);

test('long user agents are truncated to 512 characters', function () {
    Link::factory()->create(['slug' => 'docs']);

    $this->get('/docs', ['User-Agent' => str_repeat('a', 600)]);

    expect(Click::sole()->user_agent)->toHaveLength(512);
});

test('the redirect does not start a session or set cookies', function () {
    Link::factory()->create(['slug' => 'docs']);

    $response = $this->get('/docs');

    expect($response->headers->getCookies())->toBeEmpty();
});

test('unknown slugs return 404 and record nothing', function () {
    $this->get('/nope')->assertNotFound();

    expect(Click::count())->toBe(0);
});
