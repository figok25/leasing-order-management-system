<?php

// Hanya menimpa pesan aturan Password::letters() dan ::numbers(); pesan lain tetap bawaan framework.
// Aturan Password Laravel membaca terjemahan ini, bukan pesan custom di $request->validate().
return [
    'password' => [
        'letters' => 'Password harus mengandung huruf.',
        'numbers' => 'Password harus mengandung angka.',
    ],
];
