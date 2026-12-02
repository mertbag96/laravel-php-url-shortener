<?php

use App\Models\Click;
use App\Models\Link;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('index lists links newest first with click counts', function () {
    $older = Link::factory()->create(['created_at' => now()->subDay()]);
    $newer = Link::factory()->create();
    Click::factory(3)->for($newer)->create();

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('links/index')
            ->where('name', config('app.name'))
            ->has('links.data', 2)
            ->where('links.data.0.id', $newer->id)
            ->where('links.data.0.clicks_count', 3)
            ->where('links.data.0.short_url', config('app.url').'/'.$newer->slug)
            ->where('links.data.1.id', $older->id)
            ->where('links.current_page', 1)
            ->where('links.last_page', 1)
            ->where('links.per_page', 10)
            ->where('links.total', 2)
        );
});

test('index paginates by 10', function () {
    Link::factory(12)->create();

    $this->get('/?page=2')
        ->assertInertia(fn (Assert $page) => $page
            ->has('links.data', 2)
            ->where('links.current_page', 2)
            ->where('links.last_page', 2)
            ->where('links.total', 12)
        );
});

test('a link can be created with a custom slug', function () {
    $this->post('/links', ['url' => 'https://laravel.com/docs', 'slug' => '  My-Docs '])
        ->assertRedirect('/')
        ->assertInertiaFlash('success', 'Short link created.');

    expect(Link::sole())
        ->slug->toBe('my-docs')
        ->url->toBe('https://laravel.com/docs');
});

test('a random 6 character slug is generated when none is given', function () {
    $this->post('/links', ['url' => 'https://laravel.com', 'slug' => ''])
        ->assertRedirect('/');

    expect(Link::sole()->slug)->toMatch('/^[a-z0-9]{6}$/');
});

test('store validates the url', function (mixed $url) {
    $this->post('/links', ['url' => $url])
        ->assertSessionHasErrors('url');

    expect(Link::count())->toBe(0);
})->with([
    'missing' => [null],
    'not a url' => ['not a url'],
    'ftp scheme' => ['ftp://example.com/file'],
    'too long' => ['https://example.com/'.str_repeat('a', 2048)],
]);

test('store validates the slug', function (string $slug) {
    Link::factory()->create(['slug' => 'taken']);

    $this->post('/links', ['url' => 'https://example.com', 'slug' => $slug])
        ->assertSessionHasErrors('slug');

    expect(Link::count())->toBe(1);
})->with([
    'too short' => ['ab'],
    'too long' => [str_repeat('a', 33)],
    'invalid characters' => ['hello_world'],
    'reserved' => ['links'],
    'taken' => ['taken'],
    'taken with different case' => ['TAKEN'],
]);

test('edit shows the link', function () {
    $link = Link::factory()->create();

    $this->get("/links/{$link->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('links/edit')
            ->where('link', [
                'id' => $link->id,
                'slug' => $link->slug,
                'url' => $link->url,
                'short_url' => config('app.url').'/'.$link->slug,
            ])
        );
});

test('a link can be updated', function () {
    $link = Link::factory()->create(['slug' => 'old-slug']);

    $this->put("/links/{$link->id}", ['url' => 'https://example.com/new', 'slug' => 'New-Slug'])
        ->assertRedirect('/')
        ->assertInertiaFlash('success', 'Short link updated.');

    expect($link->fresh())
        ->slug->toBe('new-slug')
        ->url->toBe('https://example.com/new');
});

test('a link can keep its own slug when updated', function () {
    $link = Link::factory()->create(['slug' => 'same']);

    $this->put("/links/{$link->id}", ['url' => 'https://example.com/changed', 'slug' => 'same'])
        ->assertSessionHasNoErrors();
});

test('update requires a slug that is not used by another link', function () {
    Link::factory()->create(['slug' => 'taken']);
    $link = Link::factory()->create();

    $this->put("/links/{$link->id}", ['url' => 'https://example.com', 'slug' => ''])
        ->assertSessionHasErrors('slug');

    $this->put("/links/{$link->id}", ['url' => 'https://example.com', 'slug' => 'taken'])
        ->assertSessionHasErrors('slug');
});

test('a link and its clicks can be deleted', function () {
    $link = Link::factory()->create();
    Click::factory(2)->for($link)->create();

    $this->delete("/links/{$link->id}")
        ->assertRedirect('/')
        ->assertInertiaFlash('success', 'Short link deleted.');

    expect(Link::count())->toBe(0)
        ->and(Click::count())->toBe(0);
});

test('stats shows zero-filled daily clicks and top referrers', function () {
    Carbon::setTestNow('2026-12-03 12:00:00');

    $link = Link::factory()->create();
    Click::factory(3)->for($link)->create(['created_at' => '2026-12-03 09:00:00', 'referrer_host' => 'google.com']);
    Click::factory(2)->for($link)->create(['created_at' => '2026-11-28 23:59:59', 'referrer_host' => null]);
    Click::factory()->for($link)->create(['created_at' => '2026-11-20 10:00:00', 'referrer_host' => 'x.com']);

    $this->get("/links/{$link->id}/stats")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('links/stats')
            ->where('link.id', $link->id)
            ->where('link.clicks_count', 6)
            ->where('daily', [
                ['date' => '2026-11-27', 'clicks' => 0],
                ['date' => '2026-11-28', 'clicks' => 2],
                ['date' => '2026-11-29', 'clicks' => 0],
                ['date' => '2026-11-30', 'clicks' => 0],
                ['date' => '2026-12-01', 'clicks' => 0],
                ['date' => '2026-12-02', 'clicks' => 0],
                ['date' => '2026-12-03', 'clicks' => 3],
            ])
            ->where('top_referrers', [
                ['host' => 'google.com', 'clicks' => 3],
                ['host' => null, 'clicks' => 2],
                ['host' => 'x.com', 'clicks' => 1],
            ])
        );
});

test('unknown links return 404', function () {
    $this->get('/links/999/edit')->assertNotFound();
    $this->get('/links/999/stats')->assertNotFound();
    $this->put('/links/999', ['url' => 'https://example.com', 'slug' => 'abc'])->assertNotFound();
    $this->delete('/links/999')->assertNotFound();
});
