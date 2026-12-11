@php
    $paths = [
        'dashboard' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'globe' => 'M2 12h20 M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20z M12 2c3 3 4 6 4 10s-1 7-4 10c-3-3-4-6-4-10s1-7 4-10z',
        'phone' => 'M8 2h8a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z M11 18h2',
        'layers' => 'm2 8 10-5 10 5-10 5z M2 12l10 5 10-5 M2 16l10 5 10-5',
        'truck' => 'M3 5h12v12H3z M15 9h4l3 4v4h-7 M7 19a2 2 0 1 0 0-.01z M18 19a2 2 0 1 0 0-.01z',
        'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8z M22 21v-2a4 4 0 0 0-3-4 M16 3a4 4 0 0 1 0 8',
        'download' => 'M12 3v12 m-5-5 5 5 5-5 M4 20h16',
        'box' => 'm12 3 9 5v8l-9 5-9-5V8z M3 8l9 5 9-5 M12 13v8 M8 5l9 5',
        'bag' => 'M5 6h14l2 5v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-8z M3 11h18 M9 14a3 3 0 0 0 6 0',
        'shield' => 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z m-3-11 2 2 4-4',
        'chart' => 'M4 3v17h17 M8 16v-4 M13 16V7 M18 16v-7',
        'trend' => 'm3 17 6-6 4 4 7-8 M15 7h5v5',
        'search' => 'M10 3a7 7 0 1 0 0 14 7 7 0 0 0 0-14z m5 12 5 5',
        'alert' => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20z M12 7v6 M12 16v.1',
        'cash' => 'M3 6h18v12H3z M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z M6 12h.1 M18 12h.1',
        'calendar' => 'M4 5h16v15H4z M8 3v4 M16 3v4 M4 10h16',
        'panel' => 'M3 4h18v16H3z M9 4v16 m8-11-3 3 3 3',
        'store' => 'M4 10v10h16V10 M3 10l2-6h14l2 6 M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0 M9 20v-5h6v5',
    ];
@endphp
<svg class="admin-line-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
    <path d="{{ $paths[$name] }}"></path>
</svg>
