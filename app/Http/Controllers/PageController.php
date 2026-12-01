<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Response;

class PageController extends Controller
{
    public function homepage(): Response
    {
        $page = Page::query()
            ->homepage()
            ->published()
            ->firstOrFail();

        return response()->view($page->template->view(), compact('page'));
    }

    public function show(string $slug): Response
    {
        $page = Page::where('slug', $slug)
            ->published()
            ->firstOrFail();

        return response()->view($page->template->view(), compact('page'));
    }
}
