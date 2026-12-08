<x-layouts::app :title="__('Catat Pendapatan')">
    <div class="flex h-full w-full flex-1 flex-col gap-4">

        <x-page-header title="Catat Pendapatan" description="Catat pendapatan unit usaha Anda" />

        <livewire:unit-head.record-daily-transaction />
    </div>
</x-layouts::app>
