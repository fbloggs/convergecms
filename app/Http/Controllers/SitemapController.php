<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use Symfony\Component\HttpFoundation\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $sitemap = Sitemap::create();

        Page::query()->published()->cursor()->each(function (Page $page) use ($sitemap) {
            $path = $page->is_homepage ? '/' : "/{$page->slug}";

            $sitemap->add(
                Url::create(url($path))
                    ->setLastModificationDate($page->updated_at)
                    ->setChangeFrequency('weekly')
                    ->setPriority($page->is_homepage ? 1.0 : 0.8)
            );
        });

        return $sitemap->toResponse(request());
    }
}
