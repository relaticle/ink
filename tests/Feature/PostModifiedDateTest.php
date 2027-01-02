<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Relaticle\Ink\BlogSitemapGenerator;
use Relaticle\Ink\InkServiceProvider;
use Relaticle\Ink\Models\Post;
use Spatie\Sitemap\Sitemap;

beforeEach(function () {
    config()->set('ink.features.public_routes', true);
    config()->set('ink.layout', 'tests::layouts.empty');

    $this->app->register(InkServiceProvider::class, force: true);
    $this->app->getProvider(InkServiceProvider::class)->packageBooted();
    Route::getRoutes()->refreshNameLookups();
});

it('never reports a modified date earlier than the publication date', function (?string $publishedAt, string $updatedAt, string $modifiedAt) {
    $this->travelTo('2026-12-31 12:00:00');

    $post = Post::factory()->published()->create(['published_at' => $publishedAt, 'updated_at' => $updatedAt])->fresh();

    $sitemapUrl = collect(BlogSitemapGenerator::addToSitemap(Sitemap::create())->getTags())->firstWhere('url', $post->getUrl());

    expect($sitemapUrl->lastModificationDate->format('Y-m-d H:i:s'))->toBe($modifiedAt)
        ->and($post->getDynamicSEOData()->modified_time->format('Y-m-d H:i:s'))->toBe($modifiedAt);

    $iso = str_replace(' ', 'T', $modifiedAt).'+00:00';

    expect(Blade::render('<x-ink::structured-data :post="$post" />', ['post' => $post]))->toContain('"dateModified": "'.$iso.'"')
        ->and(Blade::render('<x-ink::meta-tags :post="$post" />', ['post' => $post]))->toContain('article:modified_time" content="'.$iso.'"');
})->with([
    'scheduled after its last edit' => ['2026-12-31 09:00:00', '2026-12-06 10:29:12', '2026-12-31 09:00:00'],
    'edited after publication' => ['2026-12-06 09:00:00', '2026-12-28 11:07:05', '2026-12-28 11:07:05'],
    'published without a date' => [null, '2026-12-06 10:29:12', '2026-12-06 10:29:12'],
]);
