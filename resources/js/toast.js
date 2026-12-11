const MAX_VISIBLE = 4;
const STACK_OFFSET = 12;
const EXIT_DURATION = 200;

const VARIANTS = {
    success: {
        role: 'status',
        duration: 3000,
        iconClass: 'bg-brand-100 text-brand-700',
        progressClass: 'bg-brand-500',
        path: '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />',
    },
    error: {
        role: 'alert',
        duration: 8000,
        iconClass: 'bg-red-100 text-red-600',
        progressClass: 'bg-red-500',
        path: '<path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />',
    },
    warning: {
        role: 'alert',
        duration: 6000,
        iconClass: 'bg-amber-100 text-amber-700',
        progressClass: 'bg-amber-400',
        path: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM10.34 3.94 1.98 18.44A1.5 1.5 0 0 0 3.28 20.75h17.44a1.5 1.5 0 0 0 1.3-2.31L13.66 3.94a1.5 1.5 0 0 0-2.64 0Z" />',
    },
    info: {
        role: 'status',
        duration: 4000,
        iconClass: 'bg-zinc-100 text-zinc-600',
        progressClass: 'bg-zinc-400',
        path: '<path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />',
    },
};

const CONTAINER_CLASS = [
    // Reserve room above the newest toast for the stack that peeks upward.
    'pointer-events-none fixed inset-x-4 top-[calc(3.5rem+0.75rem+2.25rem)] z-[1000000]',
    'lg:inset-x-auto lg:left-1/2 lg:top-15 lg:w-96 lg:-translate-x-1/2',
].join(' ');

const WRAPPER_CLASS = [
    'pointer-events-none absolute inset-x-0 top-0 origin-top',
    'transition-transform duration-200 ease-out',
].join(' ');

const CARD_CLASS = [
    'pointer-events-auto relative flex w-full items-start gap-3 overflow-hidden rounded-xl border border-zinc-200 bg-white p-3.5',
    'shadow-lg transition duration-200 ease-out',
].join(' ');

const active = [];
const timers = new WeakMap();
let container = null;

function prefersReducedMotion() {
    return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
}

function getContainer() {
    if (container && !container.isConnected) {
        active.length = 0;
        container = null;
    }

    if (!container) {
        container = document.getElementById('toast-container');

        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.className = CONTAINER_CLASS;
            document.body.appendChild(container);
        }
    }

    return container;
}

function layoutStack() {
    active.forEach((wrapper, index) => {
        const depth = active.length - 1 - index;

        wrapper.style.zIndex = String(MAX_VISIBLE - depth);
        wrapper.style.transform = depth === 0
            ? ''
            : `translateY(${-depth * STACK_OFFSET}px) scale(${1 - depth * 0.04})`;
        wrapper.toggleAttribute('inert', depth > 0);
    });
}

function startProgress(progress, duration) {
    progress.style.transition = 'none';
    progress.style.transform = 'scaleX(1)';
    void progress.offsetWidth;
    progress.style.transition = `transform ${duration}ms linear`;
    progress.style.transform = 'scaleX(0)';
}

function pauseProgress(progress, ratio) {
    progress.style.transition = 'none';
    progress.style.transform = `scaleX(${ratio})`;
}

function resumeProgress(progress, duration) {
    progress.style.transition = `transform ${duration}ms linear`;
    progress.style.transform = 'scaleX(0)';
}

function startTimer(wrapper, duration, progress) {
    if (!duration) {
        return;
    }

    const state = {
        duration,
        remaining: duration,
        startedAt: Date.now(),
        id: null,
        progress,
    };

    state.id = window.setTimeout(() => dismissToast(wrapper), state.remaining);
    timers.set(wrapper, state);

    if (progress) {
        startProgress(progress, duration);
    }
}

function pauseTimer(wrapper) {
    const state = timers.get(wrapper);

    if (!state?.id) {
        return;
    }

    clearTimeout(state.id);
    state.id = null;
    state.remaining = Math.max(0, state.remaining - (Date.now() - state.startedAt));

    if (state.progress) {
        pauseProgress(state.progress, state.remaining / state.duration);
    }
}

function resumeTimer(wrapper) {
    const state = timers.get(wrapper);

    if (!state || state.id) {
        return;
    }

    if (!state.remaining) {
        dismissToast(wrapper);
        return;
    }

    state.startedAt = Date.now();
    state.id = window.setTimeout(() => dismissToast(wrapper), state.remaining);

    if (state.progress) {
        resumeProgress(state.progress, state.remaining);
    }
}

function clearTimer(wrapper) {
    const state = timers.get(wrapper);

    if (!state) {
        return;
    }

    clearTimeout(state.id);
    timers.delete(wrapper);
}

function dismissToast(wrapper) {
    if (!wrapper || wrapper.dataset.toastState === 'leaving') {
        return;
    }

    wrapper.dataset.toastState = 'leaving';
    clearTimer(wrapper);

    const index = active.indexOf(wrapper);

    if (index !== -1) {
        active.splice(index, 1);
        layoutStack();
    }

    const card = wrapper.firstElementChild ?? wrapper;

    if (prefersReducedMotion()) {
        wrapper.remove();
        return;
    }

    card.classList.add('opacity-0', '-translate-y-2');
    window.setTimeout(() => wrapper.remove(), EXIT_DURATION);
}

function createIcon(variant) {
    const icon = document.createElement('span');
    icon.className = [
        'mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg',
        VARIANTS[variant].iconClass,
    ].join(' ');
    icon.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5" aria-hidden="true">${VARIANTS[variant].path}</svg>`;

    return icon;
}

function createProgressBar(variant) {
    const bar = document.createElement('span');
    bar.className = `absolute inset-x-0 bottom-0 h-1 origin-left ${VARIANTS[variant].progressClass}`;
    bar.setAttribute('aria-hidden', 'true');

    return bar;
}

function createCloseButton(wrapper) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = [
        '-mr-1 -mt-1 flex size-11 shrink-0 items-center justify-center rounded-lg',
        'text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-700',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
    ].join(' ');
    button.setAttribute('aria-label', 'Tutup notifikasi');
    button.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>';
    button.addEventListener('click', () => dismissToast(wrapper));

    return button;
}

export function showToast(options = {}) {
    const variant = Object.hasOwn(VARIANTS, options.icon) ? options.icon : 'info';
    const title = typeof options.title === 'string' ? options.title.trim() : '';
    const text = typeof options.text === 'string' ? options.text.trim() : '';

    if (!title && !text) {
        return;
    }

    if (active.length >= MAX_VISIBLE) {
        dismissToast(active[0]);
    }

    const wrapper = document.createElement('div');
    wrapper.className = WRAPPER_CLASS;

    const card = document.createElement('div');
    card.className = CARD_CLASS;
    card.setAttribute('role', VARIANTS[variant].role);
    card.setAttribute('aria-atomic', 'true');

    const duration = Number.isFinite(options.duration) ? options.duration : VARIANTS[variant].duration;
    const progress = duration && !prefersReducedMotion() ? createProgressBar(variant) : null;

    const body = document.createElement('div');
    body.className = 'min-w-0 flex-1';

    if (title) {
        const heading = document.createElement('p');
        heading.className = 'text-sm font-semibold text-zinc-900';
        heading.textContent = title;
        body.appendChild(heading);
    }

    if (text) {
        const message = document.createElement('p');
        message.className = `text-sm leading-snug text-zinc-600 ${title ? 'mt-0.5' : ''}`;
        message.textContent = text;
        body.appendChild(message);
    }

    card.append(createIcon(variant), body, createCloseButton(wrapper));

    if (progress) {
        card.appendChild(progress);
    }

    wrapper.appendChild(card);

    card.addEventListener('mouseenter', () => pauseTimer(wrapper));
    card.addEventListener('mouseleave', () => resumeTimer(wrapper));
    card.addEventListener('focusin', () => pauseTimer(wrapper));
    card.addEventListener('focusout', () => resumeTimer(wrapper));

    if (!prefersReducedMotion()) {
        card.classList.add('opacity-0', '-translate-y-2');
    }

    getContainer().appendChild(wrapper);
    active.push(wrapper);
    layoutStack();

    if (!prefersReducedMotion()) {
        requestAnimationFrame(() => {
            requestAnimationFrame(() => card.classList.remove('opacity-0', '-translate-y-2'));
        });
    }

    startTimer(wrapper, duration, progress);
}

// Keep the live region in the DOM before the first message so screen readers
// announce it instead of missing content inserted into a brand-new region.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', getContainer, { once: true });
} else {
    getContainer();
}
document.addEventListener('livewire:navigated', getContainer);
