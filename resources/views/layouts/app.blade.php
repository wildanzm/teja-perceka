<x-layouts::app.sidebar :title="$title ?? null">
    {{-- Pembungkus tanpa padding: memberi containing block ber-tinggi auto supaya
         `h-full` di halaman tidak mewarisi tinggi <main> dan melar mengisi viewport. --}}
    <div>
        {{ $slot }}
    </div>
</x-layouts::app.sidebar>
