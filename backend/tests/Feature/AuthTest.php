
<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('admin berhasil login ke web admin', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $response = $this->postJson('/api/login', [
        'email' => $admin->email,
        'password' => 'password',
        'platform' => 'web-admin',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.role', 'admin')
        ->assertJsonStructure([
            'data' => ['token'],
        ]);
});

test('peminjam ditolak saat login ke web admin', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $this->postJson('/api/login', [
        'email' => $peminjam->email,
        'password' => 'password',
        'platform' => 'web-admin',
    ])->assertForbidden();
});

test('admin berhasil login ke flutter', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $response = $this->postJson('/api/login', [
        'email' => $admin->email,
        'password' => 'password',
        'platform' => 'flutter-app',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.role', 'admin')
        ->assertJsonStructure([
            'data' => ['token'],
        ]);

    $token = $admin->tokens()->latest('id')->first();

    expect($token->abilities)->toBe(['platform:flutter-admin']);
});

test('peminjam berhasil login ke flutter', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $response = $this->postJson('/api/login', [
        'email' => $peminjam->email,
        'password' => 'password',
        'platform' => 'flutter-app',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.role', 'peminjam')
        ->assertJsonStructure([
            'data' => ['token'],
        ]);

    $token = $peminjam->tokens()->latest('id')->first();

    expect($token->abilities)->toBe(['platform:flutter-peminjam']);
});

test('login ditolak jika password salah', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $this->postJson('/api/login', [
        'email' => $admin->email,
        'password' => 'password-salah',
        'platform' => 'web-admin',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('success', false);
});

test('login ditolak jika email tidak terdaftar', function () {
    $this->postJson('/api/login', [
        'email' => 'tidak-ada@example.com',
        'password' => 'password',
        'platform' => 'flutter-app',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('success', false);
});

test('pengguna berhasil logout dan token dihapus', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $token = $admin->createToken('test-token', ['*'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($admin->tokens()->count())->toBe(0);
});

test('pengguna dapat mengambil profil dan permission melalui endpoint me', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.id', $peminjam->id)
        ->assertJsonPath('data.user.email', $peminjam->email)
        ->assertJsonFragment([
            'roles' => ['peminjam'],
        ])
        ->assertJsonFragment([
            'alat.view',
        ]);
});

test('endpoint me menolak pengguna tanpa token', function () {
    $this->getJson('/api/me')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

test('logout menolak pengguna tanpa token', function () {
    $this->postJson('/api/logout')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});



test('login menolak input yang tidak valid', function (array $payload) {
    $this->postJson('/api/login', $payload)
        ->assertUnprocessable()
        ->assertJsonStructure([
            'message',
            'errors',
        ]);
})->with([
    'email kosong' => [
        [
            'email' => '',
            'password' => 'password',
            'platform' => 'flutter-app',
        ],
    ],
    'format email salah' => [
        [
            'email' => 'email-tidak-valid',
            'password' => 'password',
            'platform' => 'flutter-app',
        ],
    ],
    'password kosong' => [
        [
            'email' => 'admin@example.com',
            'password' => '',
            'platform' => 'flutter-app',
        ],
    ],
    'platform tidak dikenal' => [
        [
            'email' => 'admin@example.com',
            'password' => 'password',
            'platform' => 'platform-lain',
        ],
    ],
]);

