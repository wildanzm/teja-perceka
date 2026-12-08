<x-layouts::app.sidebar :title="$title ?? null">
    {{-- Unpadded wrapper: it gives an auto-height containing block so `h-full` on a
         page does not inherit <main>'s height and stretch to fill the viewport. --}}
    <div>
        {{ $slot }}
    </div>
</x-layouts::app.sidebar>
