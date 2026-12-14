<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-[#FDFDFC] pb-[env(safe-area-inset-bottom)] relative overflow-x-clip font-sans">
    <!-- Solid circle background decoration -->
    <div class="fixed inset-0 z-[-1] pointer-events-none overflow-hidden">
        <div
            class="absolute top-[-20%] left-[-10%] w-[400px] h-[400px] md:w-[600px] md:h-[600px] rounded-full bg-brand-300 opacity-20">
        </div>
        <div
            class="absolute top-[-10%] left-[10%] w-[250px] h-[250px] md:w-[400px] md:h-[400px] rounded-full bg-brand-200 opacity-30">
        </div>
        <div
            class="absolute bottom-[-30%] right-[-10%] w-[400px] h-[400px] md:w-[700px] md:h-[700px] rounded-full bg-brand-400 opacity-[0.15]">
        </div>
    </div>

    <!-- Layout wrapper -->
    <div class="flex min-h-screen">

        <aside
            class="hidden lg:flex lg:sticky lg:top-0 lg:h-screen w-64 shrink-0 flex-col border-r border-zinc-200 bg-white shadow-sm">
            <!-- Sidebar header -->
            <div class="relative hidden border-b border-zinc-100 px-4 py-3 shrink-0 lg:block">
                <a href="{{ route('dashboard') }}" wire:navigate class="flex justify-center">
                    <img src="{{ asset('assets/images/logo-sidebar-bumdes-teja-perceka.png') }}" alt="Logo BUMDes Teja Perceka"
                        class="block h-16 w-auto max-w-full object-contain">
                </a>
            </div>

            <!-- Primary navigation -->
            <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
                @php
                    $icons = [
                        'panel' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />',
                        'chart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />',
                        'pencil' => '<path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />',
                        'book' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />',
                        'history' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h14.25M3 9h9.75M3 13.5h9.75m4.5-4.5v12m0 0-3.75-3.75M17.25 21 21 17.25" />',
                        'allocation' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 107.5 7.5h-7.5V6z" /><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0013.5 3v7.5z" />',
                        'minus' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 12H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />',
                        'plus' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />',
                        'trial-balance' => '<g fill="currentColor" stroke="none" transform="scale(0.039215686)"><path d="M442.079,320.359c0,19.228,34.651,34.816,77.394,34.816c42.743,0,77.394-15.588,77.394-34.816c0,0-0.205-2.926-0.601-4.351 l-72.692-243.45c-2.434-8.116-9.905-13.809-18.379-13.809H336.701V31.263c0-16.869-13.629-30.981-30.495-31.263 c-0.069-0.001-0.137,0.003-0.206,0.002c-0.069,0.001-0.137-0.003-0.206-0.002C288.928,0.282,275.3,14.394,275.3,31.263V58.75 H106.805c-8.474,0-15.944,5.692-18.379,13.809L15.733,316.008c-0.395,1.425-0.601,4.351-0.601,4.351 c0,19.228,34.651,34.816,77.394,34.816s77.394-15.588,77.394-34.816c0,0-0.206-2.799-0.601-4.225L110.788,120.79H275.3v377.128 c-78.67,10.17-191.239,53.604-191.239,88.423v4.992c0,11.321,9.438,20.667,20.76,20.667h201.18H507.18 c11.321,0,20.759-9.344,20.759-20.667v-4.992c0-34.82-112.569-78.253-191.239-88.423V120.79h164.512l-58.533,195.343 C442.284,317.559,442.079,320.359,442.079,320.359z M129.611,289.794c-11.012-2.709-23.647-4.251-37.084-4.251 c-13.436,0-26.071,1.541-37.084,4.251l37.083-123.23L129.611,289.794z M519.473,166.563l37.084,123.23 c-11.012-2.709-23.647-4.251-37.084-4.251c-13.436,0-26.072,1.541-37.083,4.251L519.473,166.563z" /></g>',
                        'users' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />',
                        'clock' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />',
                        'archive' => '<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />',
                        'cash' => '<path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /><text x="12" y="15.5" text-anchor="middle" font-weight="700" font-size="10" fill="currentColor" stroke="none" font-family="sans-serif">Rp</text>',
                        'transaction' => '<g fill="currentColor" stroke="none" transform="scale(0.0234375)"><path d="M157.9 504.2a352.7 352.7 0 0 1 103.5-242.4c32.5-32.5 70.3-58.1 112.4-75.9 43.6-18.4 89.9-27.8 137.6-27.8 47.8 0 94.1 9.3 137.6 27.8 42.1 17.8 79.9 43.4 112.4 75.9 10 10 19.3 20.5 27.9 31.4l-50 39.1a8 8 0 0 0 3 14.1l156.8 38.3c5 1.2 9.9-2.6 9.9-7.7l0.8-161.5c0-6.7-7.7-10.5-12.9-6.3l-47.8 37.4C770.7 146.3 648.6 82 511.5 82 277 82 86.3 270.1 82 503.8a8 8 0 0 0 8 8.2h60c4.3 0 7.8-3.5 7.9-7.8zM934 512h-60c-4.3 0-7.9 3.5-8 7.8a352.7 352.7 0 0 1-103.5 242.4 352.57 352.57 0 0 1-112.4 75.9c-43.6 18.4-89.9 27.8-137.6 27.8s-94.1-9.3-137.6-27.8a352.57 352.57 0 0 1-112.4-75.9c-10-10-19.3-20.5-27.9-31.4l49.9-39.1a8 8 0 0 0-3-14.1l-156.8-38.3c-5-1.2-9.9 2.6-9.9 7.7l-0.8 161.7c0 6.7 7.7 10.5 12.9 6.3l47.8-37.4C253.3 877.7 375.4 942 512.5 942 747 942 937.7 753.9 942 520.2a8 8 0 0 0-8-8.2z" /></g><text x="12" y="15.1" text-anchor="middle" font-weight="700" font-size="9" fill="currentColor" stroke="none" font-family="sans-serif">Rp</text>',
                        'chevron' => '<path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />',
                    ];

                    $groupIcon = fn (string $label): string => match ($label) {
                        'Pembukuan' => 'book',
                        'Transaksi' => 'transaction',
                        'Aset', 'Aset & Akses', 'Aset & Akun' => 'archive',
                        default => 'panel',
                    };

                    $item = function (string $label, string $route, string $icon): array {
                        return [
                            'label' => $label,
                            'url' => route($route),
                            'icon' => $icon,
                            'active' => request()->routeIs($route),
                        ];
                    };

                    $rekapTransaksi = $item('Rekap Transaksi', 'history-recap', 'history');
                    $jurnalUmum = $item('Jurnal Umum', 'journal.index', 'book');

                    $pembukuan = [
                        $jurnalUmum,
                        $item('Laba Rugi', 'reports.profit-loss', 'chart'),
                        $item('Alokasi Laba', 'reports.profit-allocation', 'allocation'),
                        $item('Buku Besar', 'reports.general-ledger', 'book'),
                        $item('Neraca Saldo', 'reports.trial-balance', 'trial-balance'),
                    ];

                    $pembukuanBaca = [$rekapTransaksi, ...$pembukuan];

                    $pembukuanUnit = [
                        $jurnalUmum,
                        $item('Laba Rugi', 'reports.profit-loss', 'chart'),
                        $item('Buku Besar', 'reports.general-ledger', 'book'),
                        $item('Neraca Saldo', 'reports.trial-balance', 'trial-balance'),
                    ];

                    $aset = $item('Daftar Aset', 'assets.manage', 'archive');

                    $user = auth()->user();

                    [$roleLabel, $sections] = match (true) {
                        $user->hasRole('super_admin') => ['Super Admin', [
                            ['label' => null, 'items' => [
                                $item('Dashboard Central', 'super-admin.dashboard', 'panel'),
                                $item('Manajemen User', 'super-admin.users', 'users'),
                                $item('Log Aktivitas', 'super-admin.activity-logs', 'clock'),
                            ]],
                        ]],
                        $user->hasRole('kepala_desa') => ['Kepala Desa', [
                            ['label' => null, 'items' => [
                                $item('Dashboard', 'kepala-desa.dashboard', 'chart'),
                            ]],
                            ['label' => 'Pembukuan', 'items' => $pembukuanBaca],
                            ['label' => 'Aset & Akses', 'items' => [
                                $aset,
                                $item('Kelola Hak Akses', 'kepala-desa.users', 'users'),
                            ]],
                        ]],
                        $user->hasRole('sekretaris') => ['Sekretaris', [
                            ['label' => null, 'items' => [
                                $item('Dashboard', 'sekretaris.dashboard', 'chart'),
                            ]],
                            ['label' => 'Transaksi', 'items' => [
                                $item('Catat Pendapatan', 'bumdes.record-transaction', 'plus'),
                                $item('Catat Pengeluaran', 'expenses.record', 'minus'),
                                $rekapTransaksi,
                            ]],
                            ['label' => 'Pembukuan', 'items' => $pembukuan],
                            ['label' => 'Aset', 'items' => [$aset]],
                        ]],
                        $user->hasRole('bendahara') => ['Bendahara', [
                            ['label' => null, 'items' => [
                                $item('Dashboard', 'bendahara.dashboard', 'chart'),
                            ]],
                            ['label' => 'Transaksi', 'items' => [
                                $item('Catat Pendapatan', 'bumdes.record-transaction', 'plus'),
                                $item('Catat Pengeluaran', 'expenses.record', 'minus'),
                                $rekapTransaksi,
                            ]],
                            ['label' => 'Pembukuan', 'items' => $pembukuan],
                            ['label' => 'Aset', 'items' => [$aset]],
                        ]],
                        $user->hasRole('direktur_bumdes') => ['Direktur BUMDes', [
                            ['label' => null, 'items' => [
                                $item('Dashboard', 'direktur-bumdes.dashboard', 'chart'),
                            ]],
                            ['label' => 'Transaksi', 'items' => [
                                $item('Catat Pendapatan', 'bumdes.record-transaction', 'plus'),
                                $item('Catat Pengeluaran', 'expenses.record', 'minus'),
                                $rekapTransaksi,
                            ]],
                            ['label' => 'Pembukuan', 'items' => $pembukuan],
                            ['label' => 'Aset & Akun', 'items' => [
                                $aset,
                                $item('Kelola Akun Unit', 'direktur-bumdes.manage-accounts', 'users'),
                            ]],
                        ]],
                        $user->hasRole('kepala_unit') => [
                            $user->businessUnit?->name ?? 'Unit Usaha',
                            [
                                ['label' => null, 'items' => [
                                    $item('Dashboard', 'dashboard.unit', 'chart'),
                                ]],
                                ['label' => 'Transaksi', 'items' => [
                                    $item('Catat Pendapatan', 'unit.record-transaction', 'plus'),
                                    $item('Kelola Pendapatan', 'unit.manage-prices', 'cash'),
                                    $item('Catat Pengeluaran', 'unit.record-expense', 'minus'),
                                    $rekapTransaksi,
                                ]],
                                ['label' => 'Pembukuan', 'items' => $pembukuanUnit],
                            ],
                        ],
                        $user->hasRole('pengawas') => ['Pengawas', [
                            ['label' => null, 'items' => [
                                $item('Dashboard', 'pengawas.dashboard', 'chart'),
                            ]],
                            ['label' => 'Pembukuan', 'items' => $pembukuanBaca],
                            ['label' => 'Aset', 'items' => [$aset]],
                        ]],
                        default => [null, []],
                    };

                    $sections = collect($sections)->map(function (array $section): array {
                        $section['active'] = collect($section['items'])->contains(fn (array $entry): bool => $entry['active']);

                        return $section;
                    })->all();
                @endphp

                @if ($roleLabel)
                    <p class="px-3 pt-2 pb-1 text-xs font-semibold text-zinc-400 uppercase tracking-wider">
                        {{ $roleLabel }}
                    </p>
                @endif

                @foreach ($sections as $section)
                    @if ($section['label'])
                        <div x-data="{
                                open: {{ $section['active'] ? 'true' : 'false' }},
                                init() {
                                    const saved = JSON.parse(localStorage.getItem('sidebar-groups') || '{}');
                                    if (!{{ $section['active'] ? 'true' : 'false' }} && typeof saved[@js($section['label'])] === 'boolean') {
                                        this.open = saved[@js($section['label'])];
                                    }
                                },
                                toggle() {
                                    this.open = !this.open;
                                    const saved = JSON.parse(localStorage.getItem('sidebar-groups') || '{}');
                                    saved[@js($section['label'])] = this.open;
                                    localStorage.setItem('sidebar-groups', JSON.stringify(saved));
                                },
                            }" class="pt-2">
                            <button type="button" @click="toggle()" :aria-expanded="open"
                                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 transition-colors hover:bg-zinc-100 hover:text-zinc-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="size-4 shrink-0" aria-hidden="true">
                                    {!! $icons[$groupIcon($section['label'])] !!}
                                </svg>
                                <span class="flex-1 text-left">{{ $section['label'] }}</span>
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="size-4 shrink-0 transition-transform"
                                    :class="open ? 'rotate-180' : ''" aria-hidden="true">
                                    {!! $icons['chevron'] !!}
                                </svg>
                            </button>
                            <div x-show="open" x-cloak
                                class="mt-1 ml-5 space-y-1 border-l border-zinc-200 pl-2">
                    @endif

                    @foreach ($section['items'] as $entry)
                        <a href="{{ $entry['url'] }}" wire:navigate
                            @if ($entry['active']) aria-current="page" @endif
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ $entry['active'] ? 'bg-brand-100 text-brand-800' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="size-4 shrink-0" aria-hidden="true">
                                {!! $icons[$entry['icon']] !!}
                            </svg>
                            {{ $entry['label'] }}
                        </a>
                    @endforeach

                    @if ($section['label'])
                            </div>
                        </div>
                    @endif
                @endforeach

            </nav>

            <!-- Sidebar bottom user menu -->
            <div class="relative border-t border-zinc-100 p-3" x-data="{ menuOpen: false }" @click.outside="menuOpen = false"
                @keydown.escape.window="menuOpen = false">
                <button @click="menuOpen = !menuOpen" :aria-expanded="menuOpen" aria-haspopup="menu"
                    class="flex items-center gap-3 w-full px-3 py-2 rounded-lg hover:bg-zinc-100 transition-colors">
                    <div class="flex-1 text-left min-w-0">
                        <div class="text-sm font-semibold text-zinc-800 truncate">{{ auth()->user()->name }}</div>
                        <div class="text-xs text-zinc-500 truncate">{{ auth()->user()->email }}</div>
                    </div>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="size-4 text-zinc-400 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8.25 15 12 18.75 15.75 15m-7.5-6L12 5.25 15.75 9" />
                    </svg>
                </button>

                <!-- Dropdown menu: floats above the trigger so the sidebar layout never shifts -->
                <div x-show="menuOpen" x-cloak x-transition role="menu"
                    class="absolute bottom-full left-3 right-3 mb-1 z-50 bg-white border border-zinc-200 rounded-xl shadow-lg overflow-hidden">
                    <a href="{{ route('profile.edit') }}" wire:navigate role="menuitem"
                        class="flex items-center gap-3 px-4 py-2.5 text-sm text-zinc-700 hover:bg-zinc-50 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                            stroke-width="1.5" stroke="currentColor" class="size-4 text-zinc-400">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        Pengaturan
                    </a>
                    <div class="border-t border-zinc-100"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="flex items-center gap-3 w-full px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="1.5" stroke="currentColor" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15m-3 0-3-3m0 0 3-3m-3 3H15" />
                            </svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex-1 flex flex-col min-w-0 overflow-x-clip">
            <!-- Mobile topbar -->
            <header
                class="lg:hidden sticky top-0 z-40 grid h-14 grid-cols-[2.5rem_1fr_2.5rem] items-center gap-2 border-b border-zinc-200 bg-white px-4 shrink-0">
                <div aria-hidden="true"></div>

                <a href="{{ route('dashboard') }}" wire:navigate class="flex justify-center">
                    <img src="{{ asset('assets/images/logo-sidebar-bumdes-teja-perceka.png') }}" alt="Logo BUMDes Teja Perceka"
                        class="block h-12 w-auto max-w-full object-contain">
                </a>

                <div class="relative justify-self-end" x-data="{ accountOpen: false }" @click.outside="accountOpen = false"
                    @keydown.escape.window="accountOpen = false">
                    <button type="button" @click="accountOpen = !accountOpen" :aria-expanded="accountOpen"
                        aria-haspopup="menu" aria-label="Menu akun"
                        class="flex size-10 items-center justify-center rounded-full border border-brand-200 bg-brand-50 text-brand-700 shadow-sm transition-colors hover:bg-brand-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                            stroke="currentColor" class="size-5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                        </svg>
                    </button>

                    <div x-show="accountOpen" x-cloak x-transition role="menu"
                        class="absolute right-0 top-12 w-60 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-lg">
                        <div class="border-b border-zinc-100 px-4 py-3">
                            <div class="truncate text-sm font-semibold text-zinc-800">{{ auth()->user()->name }}</div>
                            <div class="truncate text-xs text-zinc-500">{{ auth()->user()->email }}</div>
                        </div>

                        <a href="{{ route('profile.edit') }}" wire:navigate role="menuitem"
                            class="flex min-h-11 items-center gap-3 px-4 text-sm text-zinc-700 transition-colors hover:bg-zinc-50">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="size-4 text-zinc-400" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            Pengaturan
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" role="menuitem"
                                class="flex min-h-11 w-full items-center gap-3 px-4 text-sm text-red-600 transition-colors hover:bg-red-50">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="size-4" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15m-3 0-3-3m0 0 3-3m-3 3H15" />
                                </svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <!-- Page content slot -->
            <main class="flex-1 px-4 pt-2 pb-3 sm:px-6 sm:pt-4 sm:pb-6 lg:p-14">
                {{ $slot }}

                {{-- Keeps the last content clear of the fixed bottom nav --}}
                <div class="h-[calc(5.5rem+env(safe-area-inset-bottom))] lg:hidden" aria-hidden="true"></div>
            </main>
        </div>

    </div><!-- End flex wrapper -->

    <x-mobile-bottom-nav />

    @if (session()->has('impersonator_id'))
        {{-- Mobile: Fixed FAB --}}
        <div x-data="{ open: false }"
        class="fixed bottom-[calc(5.5rem+env(safe-area-inset-bottom))] right-4 z-[999999] lg:hidden">

            {{-- Circle button --}}
            <button @click="open = !open"
                class="flex size-14 items-center justify-center rounded-full border border-amber-200 bg-amber-50 text-amber-600 shadow-sm transition-colors hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-6 pointer-events-none">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
            </button>

            {{-- Popup --}}
            <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.outside="open = false"
                class="absolute bottom-18 right-0 w-64 bg-white rounded-2xl border border-zinc-200 shadow-xl p-4 flex flex-col gap-3 pointer-events-auto">
                <div class="flex items-center gap-3">
                    <div class="size-10 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-amber-600">Mode Impersonate</span>
                        <span class="text-sm font-bold text-zinc-900 truncate" title="{{ auth()->user()->name }} ({{ auth()->user()->email }})">
                            {{ auth()->user()->name }}
                        </span>
                    </div>
                </div>
                <form method="POST" action="{{ route('impersonate.stop') }}">
                    @csrf
                    <button type="submit"
                        class="w-full h-10 rounded-xl bg-red-600 text-white text-sm font-bold flex items-center justify-center gap-2 hover:bg-red-700 transition-colors active:scale-95">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="size-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        {{-- Desktop: Fixed card --}}
        <div class="hidden lg:flex fixed bottom-6 right-6 z-[999999] items-center gap-3 bg-white border border-zinc-200 shadow-lg rounded-full pl-2.5 pr-1.5 py-1.5">
            <div class="size-8 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
            </div>
            <div class="flex flex-col min-w-0 max-w-[150px]">
                <span class="text-[9px] font-extrabold uppercase tracking-wider text-amber-600 leading-tight">Mode Impersonate</span>
                <span class="text-xs font-bold text-zinc-900 truncate leading-tight" title="{{ auth()->user()->name }} ({{ auth()->user()->email }})">
                    {{ auth()->user()->name }}
                </span>
            </div>
            <form method="POST" action="{{ route('impersonate.stop') }}">
                @csrf
                <button type="submit"
                    class="h-8 px-3 rounded-full bg-red-600 text-white text-[11px] font-bold flex items-center gap-1.5 hover:bg-red-700 transition-colors active:scale-95 shrink-0"
                    title="Keluar dari mode impersonasi">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="size-3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                    </svg>
                    Keluar
                </button>
            </form>
        </div>
    @endif

    @if (session()->has('toast'))
        <script id="flash-toast" type="application/json">@json(session('toast'))</script>
    @endif

    @fluxScripts
</body>

</html>

