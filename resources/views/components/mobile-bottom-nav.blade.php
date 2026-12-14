@php
    $user = auth()->user();

    $dashboardRoute = match (true) {
        $user->hasRole('super_admin') => 'super-admin.dashboard',
        $user->hasRole('kepala_unit') => 'dashboard.unit',
        $user->hasRole('sekretaris') => 'sekretaris.dashboard',
        $user->hasRole('bendahara') => 'bendahara.dashboard',
        $user->hasRole('direktur_bumdes') => 'direktur-bumdes.dashboard',
        $user->hasRole('kepala_desa') => 'kepala-desa.dashboard',
        $user->hasRole('pengawas') => 'pengawas.dashboard',
        default => 'dashboard',
    };

    $icons = [
        'home' => ['m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25'],
        'pencil' => ['m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10'],
        'history' => ['M3 4.5h14.25M3 9h9.75M3 13.5h9.75m4.5-4.5v12m0 0-3.75-3.75M17.25 21 21 17.25'],
        'chart' => ['M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z'],
        'archive' => ['M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z'],
        'users' => ['M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
        'clock' => ['M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        'grid' => ['M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z'],
        'book' => ['M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25'],
        'cash' => ['M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z'],
        'minus' => ['M15 12H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        'plus' => ['M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        'trial-balance' => '<g fill="currentColor" stroke="none" transform="scale(0.039215686)"><path d="M442.079,320.359c0,19.228,34.651,34.816,77.394,34.816c42.743,0,77.394-15.588,77.394-34.816c0,0-0.205-2.926-0.601-4.351 l-72.692-243.45c-2.434-8.116-9.905-13.809-18.379-13.809H336.701V31.263c0-16.869-13.629-30.981-30.495-31.263 c-0.069-0.001-0.137,0.003-0.206,0.002c-0.069,0.001-0.137-0.003-0.206-0.002C288.928,0.282,275.3,14.394,275.3,31.263V58.75 H106.805c-8.474,0-15.944,5.692-18.379,13.809L15.733,316.008c-0.395,1.425-0.601,4.351-0.601,4.351 c0,19.228,34.651,34.816,77.394,34.816s77.394-15.588,77.394-34.816c0,0-0.206-2.799-0.601-4.225L110.788,120.79H275.3v377.128 c-78.67,10.17-191.239,53.604-191.239,88.423v4.992c0,11.321,9.438,20.667,20.76,20.667h201.18H507.18 c11.321,0,20.759-9.344,20.759-20.667v-4.992c0-34.82-112.569-78.253-191.239-88.423V120.79h164.512l-58.533,195.343 C442.284,317.559,442.079,320.359,442.079,320.359z M129.611,289.794c-11.012-2.709-23.647-4.251-37.084-4.251 c-13.436,0-26.071,1.541-37.084,4.251l37.083-123.23L129.611,289.794z M519.473,166.563l37.084,123.23 c-11.012-2.709-23.647-4.251-37.084-4.251c-13.436,0-26.072,1.541-37.083,4.251L519.473,166.563z" /></g>',
        'close' => ['M6 18 18 6M6 6l12 12'],
        'transaction' => '<g fill="currentColor" stroke="none" transform="scale(0.0234375)"><path d="M157.9 504.2a352.7 352.7 0 0 1 103.5-242.4c32.5-32.5 70.3-58.1 112.4-75.9 43.6-18.4 89.9-27.8 137.6-27.8 47.8 0 94.1 9.3 137.6 27.8 42.1 17.8 79.9 43.4 112.4 75.9 10 10 19.3 20.5 27.9 31.4l-50 39.1a8 8 0 0 0 3 14.1l156.8 38.3c5 1.2 9.9-2.6 9.9-7.7l0.8-161.5c0-6.7-7.7-10.5-12.9-6.3l-47.8 37.4C770.7 146.3 648.6 82 511.5 82 277 82 86.3 270.1 82 503.8a8 8 0 0 0 8 8.2h60c4.3 0 7.8-3.5 7.9-7.8zM934 512h-60c-4.3 0-7.9 3.5-8 7.8a352.7 352.7 0 0 1-103.5 242.4 352.57 352.57 0 0 1-112.4 75.9c-43.6 18.4-89.9 27.8-137.6 27.8s-94.1-9.3-137.6-27.8a352.57 352.57 0 0 1-112.4-75.9c-10-10-19.3-20.5-27.9-31.4l49.9-39.1a8 8 0 0 0-3-14.1l-156.8-38.3c-5-1.2-9.9 2.6-9.9 7.7l-0.8 161.7c0 6.7 7.7 10.5 12.9 6.3l47.8-37.4C253.3 877.7 375.4 942 512.5 942 747 942 937.7 753.9 942 520.2a8 8 0 0 0-8-8.2z" /></g><text x="12" y="15.1" text-anchor="middle" font-weight="700" font-size="9" fill="currentColor" stroke="none" font-family="sans-serif">Rp</text>',
    ];

    $renderIcon = fn (string $key): string => is_array($icons[$key])
        ? implode('', array_map(fn (string $d): string => '<path stroke-linecap="round" stroke-linejoin="round" d="'.$d.'" />', $icons[$key]))
        : $icons[$key];

    $makeItem = fn (string $label, string $routeName, string $icon) => [
        'label' => $label,
        'route' => $routeName,
        'icon' => $icon,
        'active' => request()->routeIs($routeName),
    ];

    $makeGroup = function (string $key, string $label, string $icon, array $children) {
        $children = array_values(array_filter($children));

        return [
            'key' => $key,
            'label' => $label,
            'icon' => $icon,
            'children' => $children,
            'active' => collect($children)->contains(fn (array $child) => $child['active']),
        ];
    };

    $beranda = $makeItem('Beranda', $dashboardRoute, 'home');
    $aset = $makeItem('Aset', 'assets.manage', 'archive');
    $rekapTransaksi = $makeItem('Rekap Transaksi', 'history-recap', 'history');
    $jurnalUmum = $makeItem('Jurnal Umum', 'journal.index', 'book');

    $transaksi = $makeGroup('transaksi', 'Transaksi', 'transaction', $user->hasRole('kepala_unit')
        ? [
            $makeItem('Catat Pendapatan', 'unit.record-transaction', 'plus'),
            $makeItem('Kelola Pendapatan', 'unit.manage-prices', 'cash'),
            $makeItem('Catat Pengeluaran', 'unit.record-expense', 'minus'),
            $rekapTransaksi,
        ]
        : [
            $makeItem('Catat Pendapatan', 'bumdes.record-transaction', 'plus'),
            $makeItem('Catat Pengeluaran', 'expenses.record', 'minus'),
            $rekapTransaksi,
        ]);

    $pembukuan = $makeGroup('pembukuan', 'Pembukuan', 'book', [
        $jurnalUmum,
        $makeItem('Laba Rugi', 'reports.profit-loss', 'chart'),
        $user->hasRole('kepala_unit') ? null : $makeItem('Alokasi Laba', 'reports.profit-allocation', 'chart'),
        $makeItem('Buku Besar', 'reports.general-ledger', 'book'),
        $makeItem('Neraca Saldo', 'reports.trial-balance', 'trial-balance'),
    ]);

    $pembukuanBaca = $makeGroup('pembukuan', 'Pembukuan', 'book', [
        $rekapTransaksi,
        $jurnalUmum,
        $makeItem('Laba Rugi', 'reports.profit-loss', 'chart'),
        $makeItem('Alokasi Laba', 'reports.profit-allocation', 'chart'),
        $makeItem('Buku Besar', 'reports.general-ledger', 'book'),
        $makeItem('Neraca Saldo', 'reports.trial-balance', 'trial-balance'),
    ]);

    $slots = match (true) {
        $user->hasRole('super_admin') => [
            $beranda,
            $makeItem('Pengguna', 'super-admin.users', 'users'),
            $makeItem('Log', 'super-admin.activity-logs', 'clock'),
        ],
        $user->hasRole('kepala_desa') => [
            $beranda,
            $pembukuanBaca,
            $aset,
            $makeItem('Hak Akses', 'kepala-desa.users', 'users'),
        ],
        $user->hasRole('direktur_bumdes') => [
            $beranda,
            $transaksi,
            $pembukuan,
            $makeGroup('lainnya', 'Lainnya', 'grid', [
                $aset,
                $makeItem('Akun Unit', 'direktur-bumdes.manage-accounts', 'users'),
            ]),
        ],
        $user->hasRole('sekretaris'), $user->hasRole('bendahara') => [
            $beranda,
            $transaksi,
            $pembukuan,
            $aset,
        ],
        $user->hasRole('kepala_unit') => [
            $beranda,
            $transaksi,
            $pembukuan,
        ],
        $user->hasRole('pengawas') => [
            $beranda,
            $pembukuanBaca,
            $aset,
        ],
        default => [],
    };
@endphp

@if (count($slots))
    <div x-data="{ open: null }" @keydown.escape.window="open = null" class="lg:hidden">

        <nav aria-label="Navigasi utama"
            class="fixed inset-x-4 bottom-[calc(12px+env(safe-area-inset-bottom))] z-40 mx-auto max-w-md">
            <div
                class="flex h-16 items-center gap-0.5 rounded-full border border-zinc-200 bg-white/95 px-2 shadow-[0_8px_30px_-12px_rgba(0,0,0,0.3)] backdrop-blur">

                @foreach ($slots as $entry)
                    @php
                        $baseClass = 'flex h-14 flex-1 flex-col items-center justify-center gap-0.5 px-0.5 text-[11px] leading-4 transition-colors duration-200';
                        $stateClass = $entry['active']
                            ? 'font-semibold text-brand-700'
                            : 'font-medium text-zinc-600 hover:text-brand-700';
                    @endphp

                    @if (isset($entry['children']))
                        <button type="button" @click="open = open === '{{ $entry['key'] }}' ? null : '{{ $entry['key'] }}'"
                            :aria-expanded="open === '{{ $entry['key'] }}'" aria-haspopup="dialog"
                            class="{{ $baseClass }} {{ $stateClass }}">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="{{ $entry['active'] ? 2 : 1.5 }}" stroke="currentColor"
                                class="size-[22px] shrink-0" aria-hidden="true">
                                {!! $renderIcon($entry['icon']) !!}
                            </svg>
                            <span class="max-w-full truncate">{{ $entry['label'] }}</span>
                        </button>
                    @else
                        <a href="{{ route($entry['route']) }}" wire:navigate
                            @if ($entry['active']) aria-current="page" @endif
                            class="{{ $baseClass }} {{ $stateClass }}">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="{{ $entry['active'] ? 2 : 1.5 }}" stroke="currentColor"
                                class="size-[22px] shrink-0" aria-hidden="true">
                                {!! $renderIcon($entry['icon']) !!}
                            </svg>
                            <span class="max-w-full truncate">{{ $entry['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </nav>

        {{-- Backdrop --}}
        <div x-show="open !== null" x-cloak x-transition.opacity @click="open = null"
            class="fixed inset-0 z-50 bg-black/40" aria-hidden="true"></div>

        {{-- Group sheets --}}
        @foreach ($slots as $entry)
            @if (isset($entry['children']))
                <div x-show="open === '{{ $entry['key'] }}'" x-cloak role="dialog"
                    aria-label="Menu {{ $entry['label'] }}"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="translate-y-full opacity-0"
                    x-transition:enter-end="translate-y-0 opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-y-0 opacity-100"
                    x-transition:leave-end="translate-y-full opacity-0"
                    class="fixed inset-x-0 bottom-0 z-50 rounded-t-3xl border-t border-zinc-200 bg-white shadow-[0_-8px_32px_-8px_rgba(0,0,0,0.2)]">
                    <div class="mx-auto mt-2.5 h-1 w-10 rounded-full bg-zinc-300" aria-hidden="true"></div>

                    <div class="max-h-[80vh] overflow-y-auto px-4 pb-[calc(1rem+env(safe-area-inset-bottom))] pt-3">
                        <div class="mb-2 flex items-center justify-between">
                            <p class="text-sm font-semibold text-zinc-900">{{ $entry['label'] }}</p>
                            <button type="button" @click="open = null" aria-label="Tutup menu"
                                class="flex size-9 items-center justify-center rounded-full text-zinc-500 transition-colors hover:bg-zinc-100 hover:text-zinc-800">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="size-5" aria-hidden="true">
                                    @foreach ($icons['close'] as $path)
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}" />
                                    @endforeach
                                </svg>
                            </button>
                        </div>

                        <div class="flex flex-col gap-1">
                            @foreach ($entry['children'] as $child)
                                <a href="{{ route($child['route']) }}" wire:navigate
                                    @if ($child['active']) aria-current="page" @endif
                                    class="flex min-h-12 items-center gap-3 rounded-xl px-3 text-sm transition-colors duration-150 {{ $child['active'] ? 'font-semibold text-brand-700' : 'font-medium text-zinc-700 hover:text-brand-700' }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke-width="{{ $child['active'] ? 2 : 1.5 }}" stroke="currentColor"
                                        class="size-5 shrink-0 {{ $child['active'] ? 'text-brand-700' : 'text-zinc-400' }}"
                                        aria-hidden="true">
                                        {!! $renderIcon($child['icon']) !!}
                                    </svg>
                                    {{ $child['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
@endif
