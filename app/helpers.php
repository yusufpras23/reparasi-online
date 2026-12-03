<?php

use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    function rupiah(int|float|null $angka): string
    {
        return 'Rp '.number_format((float) $angka, 0, ',', '.');
    }
}

if (! function_exists('tgl')) {
    /** Tanggal format Indonesia, mis. "3 Feb 2025" atau dengan jam "3 Feb 2025 14:05". */
    function tgl(?Carbon $c, bool $jam = false): string
    {
        if (! $c) {
            return '-';
        }

        return $c->locale('id')->translatedFormat($jam ? 'j M Y H:i' : 'j M Y');
    }
}
