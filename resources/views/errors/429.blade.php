<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="app-canvas min-h-screen antialiased relative overflow-x-hidden">

    <div class="flex min-h-dvh flex-col items-center justify-center gap-4 p-4 sm:gap-6 sm:p-6 md:p-10">
        <div class="flex w-full max-w-md flex-col gap-4">
            <a href="{{ route('home') }}" class="flex flex-col items-center font-medium" wire:navigate>
                <img src="{{ asset('assets/images/logo-bumdes-teja-perceka.png') }}" alt="Logo BUMDes Teja Perceka" class="h-28 w-auto max-w-[320px] object-contain sm:h-32">
            </a>
            <div class="flex flex-col items-center gap-6 bg-white rounded-2xl p-6 sm:p-10 shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-brand-500">
                <div class="flex flex-col items-center gap-2 text-center">
                    <h1 class="text-6xl font-bold text-red-500">429</h1>
                    <h2 class="text-xl font-semibold text-zinc-900">Terlalu Banyak Permintaan</h2>
                    <p class="text-sm text-zinc-600">Anda melakukan terlalu banyak permintaan dalam waktu singkat. Silakan tunggu beberapa saat.</p>
                </div>
            </div>
        </div>
    </div>

    @fluxScripts
</body>

</html>
