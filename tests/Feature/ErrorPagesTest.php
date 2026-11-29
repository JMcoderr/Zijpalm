<?php

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

it('explains how to recover from an expired form', function () {
    Route::post('/_test/expired-form', fn () => throw new TokenMismatchException);

    $this->post('/_test/expired-form')
        ->assertStatus(419)
        ->assertSee('Je formulier is verlopen en niet verstuurd.');
});

it('gives a next step without showing technical errors in production mode', function () {
    config(['app.debug' => false]);
    Route::get('/_test/site-error', fn () => throw new RuntimeException('Internal database error'));

    $this->get('/_test/site-error')
        ->assertInternalServerError()
        ->assertSee('Controleer eerst of je actie is gelukt')
        ->assertDontSee('Internal database error');
});
