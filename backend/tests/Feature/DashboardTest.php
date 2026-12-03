<?php

use App\Models\User;

test('guests are redirected from the dashboard', function () {
    $this->get(route('dashboard', ['locale' => 'en']))->assertRedirect();
});

test('new users cannot visit the dashboard', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard', ['locale' => 'en']))->assertForbidden();
});

test('authors can visit the dashboard', function () {
    $this->actingAs(User::factory()->author()->create())->get(route('dashboard', ['locale' => 'en']))->assertOk();
});
