<?php

test('halaman utama mengarahkan tamu ke halaman login', function () {
    $this->get('/')->assertRedirect(route('login'));
    $this->get('/login')->assertOk()->assertSee('DwiGear');
});
