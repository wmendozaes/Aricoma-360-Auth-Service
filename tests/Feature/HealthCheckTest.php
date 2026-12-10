<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDOException;

it('returns readiness and preserves a valid request id', function (): void {
    $requestId = (string) Str::uuid();

    $this->withHeader('X-Request-Id', $requestId)
        ->getJson('/api/v1/health')
        ->assertOk()
        ->assertHeader('X-Request-Id', $requestId)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.service', 'aricoma-auth-service')
        ->assertJsonPath('data.checks.database', 'available')
        ->assertJsonPath('meta.request_id', $requestId);
});

it('replaces an invalid request id with a generated uuid', function (): void {
    $response = $this->withHeader('X-Request-Id', "not-a-uuid\r\nX-Injected: value")
        ->getJson('/api/v1/health')
        ->assertOk();

    expect(Str::isUuid($response->headers->get('X-Request-Id')))->toBeTrue();
});

it('allows configured browser origins but not arbitrary origins', function (): void {
    $this->withHeader('Origin', 'http://localhost:4200')
        ->getJson('/api/v1/health')
        ->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:4200');

    $this->withHeaders([
        'Origin' => 'https://untrusted.example',
        'Access-Control-Request-Method' => 'GET',
    ])->options('/api/v1/health')
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:4200');
});

it('returns an unavailable response without leaking database details', function (): void {
    DB::shouldReceive('connection')
        ->once()
        ->andThrow(new PDOException('private database connection detail'));

    $this->getJson('/api/v1/health')
        ->assertStatus(503)
        ->assertJsonPath('success', false)
        ->assertJsonPath('errors.database.0', 'No disponible')
        ->assertDontSee('private database connection detail');
});
