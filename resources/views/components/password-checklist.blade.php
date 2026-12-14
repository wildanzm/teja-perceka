@props(['value' => ''])

@php
    $checks = \App\Support\PasswordPolicy::check($value);
    $met = collect($checks)->where('passed', true)->count();
    $complete = $met === count($checks);
@endphp

<div class="mt-1.5 space-y-1">
    <p class="text-xs font-medium {{ $complete ? 'text-emerald-700' : 'text-zinc-600' }}">
        {{ $met }} dari {{ count($checks) }} ketentuan terpenuhi
    </p>
    <ul class="space-y-0.5 text-xs">
        @foreach ($checks as $check)
            <li class="flex items-center gap-1.5 {{ $check['passed'] ? 'text-emerald-700' : 'text-zinc-600' }}">
                @if ($check['passed'])
                    <svg class="size-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                @else
                    <svg class="size-3.5 shrink-0 text-zinc-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                        <circle cx="12" cy="12" r="8" />
                    </svg>
                @endif
                <span>{{ $check['label'] }}</span>
            </li>
        @endforeach
    </ul>
</div>
