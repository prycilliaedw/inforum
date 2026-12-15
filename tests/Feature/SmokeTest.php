<?php

namespace Tests\Feature;

use Tests\TestCase;

class SmokeTest extends TestCase
{
    public function test_homepage_shows_public_institutional_site(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Program Studi Informatika')
            ->assertSee('Masuk ke portal')
            ->assertSee('Selamat datang di INFORUM');
    }
}
