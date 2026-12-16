<?php

test('halaman utama mengarahkan ke panel admin', function () {
    $response = $this->get('/');

    $response->assertRedirect('/admin');
});
