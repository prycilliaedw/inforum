<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    public function test_public_home_lists_published_cms_pages_but_not_drafts(): void
    {
        $publishedId = DB::table('cms_pages')->insertGetId([
            'title' => 'Profil Program Studi',
            'slug' => 'profil-program-studi',
            'content' => 'Informasi publik untuk calon mahasiswa.',
            'status' => 'published',
        ]);
        DB::table('cms_pages')->insert([
            'title' => 'Draft internal',
            'slug' => 'draft-internal',
            'content' => 'Konten yang belum diterbitkan.',
            'status' => 'draft',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee(route('public.pages.show', 'profil-program-studi'), false)
            ->assertSee('Profil Program Studi')
            ->assertDontSee('Draft internal');

        $this->get(route('public.pages.show', 'profil-program-studi'))
            ->assertOk()
            ->assertSee('Informasi publik untuk calon mahasiswa.')
            ->assertSee('Terakhir diperbarui');

        $this->assertDatabaseHas('cms_pages', ['id' => $publishedId, 'status' => 'published']);
    }

    public function test_unpublished_cms_pages_are_not_accessible_by_url(): void
    {
        DB::table('cms_pages')->insert([
            'title' => 'Draft internal',
            'slug' => 'draft-internal',
            'content' => 'Konten yang belum diterbitkan.',
            'status' => 'draft',
        ]);

        $this->get(route('public.pages.show', 'draft-internal'))->assertNotFound();
    }
}
