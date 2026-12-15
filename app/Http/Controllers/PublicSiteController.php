<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'pages' => $this->publishedPages()->limit(4)->get(['title', 'slug', 'content']),
        ]);
    }

    public function page(string $slug): View
    {
        $page = DB::table('cms_pages')
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first(['title', 'slug', 'content', 'updated_at']);

        abort_if($page === null, 404);

        return view('public.pages.show', [
            'page' => $page,
            'pages' => $this->publishedPages()->get(['title', 'slug']),
        ]);
    }

    private function publishedPages(): \Illuminate\Database\Query\Builder
    {
        return DB::table('cms_pages')
            ->where('status', 'published')
            ->orderBy('title');
    }
}
