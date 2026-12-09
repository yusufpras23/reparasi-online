<?php

// Info bengkel yang tampil di halaman customer. Ubah lewat file .env.
return [
    'nama' => env('BENGKEL_NAMA', 'Auto Look Body Specialist'),
    'jam_buka' => env('BENGKEL_JAM_BUKA', 'Senin–Sabtu · 08.00–17.00'),
    'alamat' => env('BENGKEL_ALAMAT', ''),
];
