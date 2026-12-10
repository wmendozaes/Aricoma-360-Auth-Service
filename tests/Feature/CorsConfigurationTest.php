<?php

it('allows the CSRF header on browser refresh preflight requests', function (): void {
    $response = $this->withHeaders([
        'Origin' => 'http://localhost:4200',
        'Access-Control-Request-Method' => 'POST',
        'Access-Control-Request-Headers' => 'content-type,x-csrf-token',
    ])->options('/api/v1/auth/refresh')
        ->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:4200')
        ->assertHeader('Access-Control-Allow-Credentials', 'true');

    expect(strtolower((string) $response->baseResponse->headers->get('Access-Control-Allow-Headers', '')))
        ->toContain('x-csrf-token');
});
