<x-layouts::auth.split :title="__('Login Berhasil')">
    <div class="flex flex-col items-center gap-3 py-8 text-center">
        <span class="flex size-14 items-center justify-center rounded-full bg-emerald-100">
            <svg class="size-7 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
        </span>
        <h1 class="text-xl font-bold tracking-tight text-zinc-900 sm:text-2xl">Login Berhasil!</h1>
        <p class="text-sm text-zinc-500">Selamat datang kembali, {{ $name }}. Anda akan dialihkan ke dashboard. <a href="{{ $next }}" class="font-medium text-brand-600 hover:underline">Klik di sini jika tidak dialihkan</a></p>
    </div>

    <script id="login-success-toast">
        document.addEventListener('DOMContentLoaded', () => {
            window.toast?.({
                icon: 'success',
                title: 'Login Berhasil!',
                text: 'Selamat datang kembali, ' + @json($name) + '!',
            });

            window.setTimeout(() => {
                window.location.href = @json($next);
            }, 2500);
        }, { once: true });
    </script>
</x-layouts::auth.split>
