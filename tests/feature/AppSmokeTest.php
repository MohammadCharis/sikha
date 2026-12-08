<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

final class AppSmokeTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withRoutes([
            [
                'get',
                '/',
                'Home::index',
            ],
            [
                'get',
                'login',
                'Auth::login',
            ],
            [
                'post',
                'api/presensi',
                'Api\Presensi::index',
            ],
        ]);
    }

    public function testHomeRedirectsToLogin(): void
    {
        $result = $this->get('/');
        $result->assertRedirectTo(site_url('login'));
    }

    public function testLoginPageLoads(): void
    {
        $result = $this->get('/login');
        $result->assertStatus(200);
        $result->assertSee('Login');
    }

    public function testApiPresensiRejectsUnauthenticatedPost(): void
    {
        $result = $this->withBodyFormat('json')->post('api/presensi', ['qr_code' => 'abc']);
        $result->assertStatus(401);
    }
}
