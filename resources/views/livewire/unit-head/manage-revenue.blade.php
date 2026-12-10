<div class="flex flex-col gap-6 max-w-full mx-auto w-full pb-20">

    <x-page-header title="Kelola Pendapatan" />

    {{-- Add new category button --}}
    <div class="flex justify-end">
        <button type="button" wire:click="$set('showCreateForm', true)"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold transition-all active:scale-95 bg-brand-600 text-white hover:bg-brand-700 shadow-sm">
            <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Tambah Kategori Baru
        </button>
    </div>

    @php
        // Options for the custom select: keeps the dropdown inside the modal
        // instead of letting a native popup overflow it.
        $accountOptions = $revenueAccounts
            ->map(fn ($account) => ['id' => $account->id, 'label' => $account->code.' | '.$account->name])
            ->values()
            ->all();

        $typeOptions = [
            ['id' => 'harga_x_qty', 'label' => 'Harga × Jumlah'],
            ['id' => 'tahunan', 'label' => 'Tahunan'],
            ['id' => 'bebas', 'label' => 'Bebas'],
        ];
    @endphp

    {{-- New category modal --}}
    @if ($showCreateForm)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true"
            aria-labelledby="create-category-title" aria-describedby="create-category-desc">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="fixed inset-0 bg-zinc-900/50 backdrop-blur-sm" wire:click="$set('showCreateForm', false)"
                    aria-hidden="true"></div>

                <div class="relative w-full max-w-lg rounded-2xl bg-white shadow-xl ring-1 ring-black/5"
                    x-data x-on:keydown.escape.window="$wire.set('showCreateForm', false)"
                    x-init="$nextTick(() => $refs.categoryName?.focus())">
                    <div class="flex items-start justify-between gap-4 rounded-t-2xl border-b border-zinc-100 bg-zinc-50 px-6 py-4">
                        <div class="min-w-0">
                            <h3 id="create-category-title" class="text-lg font-semibold text-zinc-900">Tambah Kategori Pendapatan</h3>
                            <p id="create-category-desc" class="mt-0.5 text-sm text-zinc-600">Kategori baru akan langsung muncul di form Catat Pendapatan Harian.</p>
                        </div>
                        <button type="button" wire:click="$set('showCreateForm', false)" aria-label="Tutup modal"
                            class="-mr-2 inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-zinc-600 transition-colors hover:bg-zinc-200/80 hover:text-zinc-900 focus:outline-none focus-visible:bg-zinc-900 focus-visible:text-white">
                            <svg class="size-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                                viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form wire:submit.prevent="createCategory">
                        <div class="flex flex-col gap-5 p-6">

                            {{-- Category name --}}
                            <div class="flex flex-col gap-1.5">
                                <label for="create-category-name" class="text-sm font-semibold text-zinc-700">
                                    Nama Kategori <span class="text-red-600" aria-hidden="true">*</span>
                                </label>
                                <input type="text" id="create-category-name" x-ref="categoryName" wire:model="categoryName"
                                    placeholder="cth: Sewa Pelampung, Tiket VIP..."
                                    aria-invalid="{{ $errors->has('categoryName') ? 'true' : 'false' }}"
                                    @error('categoryName') aria-describedby="create-category-name-error" @enderror
                                    class="h-11 w-full rounded-xl border-2 border-zinc-200 bg-white px-3.5 text-sm text-zinc-900 transition-colors focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus:border-red-600 aria-[invalid=true]:focus:ring-red-600/20">
                                @error('categoryName')
                                    <p id="create-category-name-error" class="text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Income account: custom select stays inside the modal --}}
                            <x-select-field
                                id="create-category-account"
                                property="categoryAccountId"
                                :seed="$categoryAccountId"
                                :options="$accountOptions"
                                label="Masuk ke Akun"
                                placeholder="Pilih akun pendapatan"
                                :error="$errors->first('categoryAccountId')" />

                            {{-- Category type: same custom dropdown as the account field --}}
                            <div class="flex flex-col gap-1.5">
                                <x-select-field
                                    id="create-category-type"
                                    property="categoryType"
                                    :seed="$categoryType"
                                    :options="$typeOptions"
                                    label="Tipe Kategori"
                                    placeholder="Pilih tipe kategori"
                                    :error="$errors->first('categoryType')" />
                                <p id="create-category-type-help" class="text-xs leading-relaxed text-zinc-500">
                                    @if ($categoryType === 'harga_x_qty')
                                        Pendapatan = harga satuan × jumlah pengunjung/item.
                                    @elseif ($categoryType === 'tahunan')
                                        Nominal dibagi 12 per bulan untuk laporan bulanan.
                                    @else
                                        Tidak ada harga tetap — nominal diisi bebas tiap kali input transaksi.
                                    @endif
                                </p>
                            </div>

                            {{-- Price (conditional) --}}
                            @if ($categoryType !== 'bebas')
                                <div class="flex flex-col gap-1.5">
                                    <label for="create-category-price" class="text-sm font-semibold text-zinc-700">
                                        {{ $categoryType === 'tahunan' ? 'Harga per Tahun (Rp)' : 'Harga Satuan (Rp)' }}
                                        <span class="text-red-600" aria-hidden="true">*</span>
                                    </label>
                                    <div class="relative">
                                        <span aria-hidden="true"
                                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-medium text-zinc-500">Rp</span>
                                        <input type="text" inputmode="numeric" id="create-category-price"
                                            wire:model="categoryPrice" placeholder="0"
                                            aria-invalid="{{ $errors->has('categoryPrice') ? 'true' : 'false' }}"
                                            @error('categoryPrice') aria-describedby="create-category-price-error" @enderror
                                            x-data
                                            x-init="$el.value = $el.value.replace(/\D/g,'').replace(/\B(?=(\d{3})+(?!\d))/g,'.')"
                                            x-on:input="$el.value = $el.value.replace(/\D/g,'').replace(/\B(?=(\d{3})+(?!\d))/g,'.')"
                                            class="h-11 w-full rounded-xl border-2 border-zinc-200 bg-white pl-10 pr-3.5 text-sm text-zinc-900 transition-colors focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus:border-red-600 aria-[invalid=true]:focus:ring-red-600/20">
                                    </div>
                                    @error('categoryPrice')
                                        <p id="create-category-price-error" class="text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            @else
                                <div class="flex flex-col gap-1.5">
                                    <span class="text-sm font-semibold text-zinc-500">Harga</span>
                                    <div
                                        class="flex h-11 w-full items-center rounded-xl border-2 border-zinc-100 bg-zinc-50 px-3.5 text-sm italic text-zinc-500">
                                        Tidak ada — diisi bebas saat transaksi
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Action buttons --}}
                        <div
                            class="flex flex-col-reverse gap-3 rounded-b-2xl border-t border-zinc-100 bg-zinc-50 px-6 py-4 sm:flex-row sm:justify-end">
                            <button type="button" wire:click="$set('showCreateForm', false)"
                                class="inline-flex h-11 items-center justify-center rounded-xl border border-zinc-300 bg-white px-5 text-sm font-semibold text-zinc-700 shadow-sm transition-colors hover:bg-zinc-50 focus:outline-none focus:ring-4 focus:ring-zinc-300/40">
                                Batal
                            </button>
                            <button type="submit"
                                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-brand-700 focus:outline-none focus:ring-4 focus:ring-brand-700/20 disabled:cursor-not-allowed disabled:opacity-60"
                                wire:loading.attr="disabled" wire:target="createCategory">
                                <span wire:loading.remove wire:target="createCategory" class="flex items-center gap-2">
                                    <svg class="size-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                                        viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Simpan Kategori
                                </span>
                                <span wire:loading wire:target="createCategory">Menyimpan...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Existing category list (price editing) --}}
    <div>
        <h2 class="text-base font-semibold text-zinc-700 mb-3 flex items-center gap-2">
            <svg class="size-4 text-zinc-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
            </svg>
            Edit Harga Kategori
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @php
                $editableCategories = $categories->filter(fn($c) => $c->type->value !== 'bebas');
                $bebasCategories = $categories->filter(fn($c) => $c->type->value === 'bebas');
            @endphp

            @forelse ($editableCategories as $category)
                <div class="group bg-white p-5 rounded-2xl shadow-sm border border-brand-100 flex flex-col gap-4">
                    <div class="flex justify-between items-start gap-4">
                        <h3 class="text-base font-semibold text-zinc-900">{{ $category->name }}</h3>
                        <div class="flex items-center gap-1.5">
                            <button type="button" wire:click="editCategory({{ $category->id }})" title="Edit Kategori"
                                class="inline-flex items-center justify-center size-7 rounded-lg text-amber-600 bg-amber-50 hover:bg-amber-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                            </button>
                            <button type="button" wire:click="confirmDelete({{ $category->id }})" title="Hapus"
                                class="inline-flex items-center justify-center size-7 rounded-lg text-red-600 bg-red-50 hover:bg-red-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <form wire:submit.prevent="updatePrice({{ $category->id }})" class="flex flex-col gap-3 mt-auto">
                        <div>
                            <label for="price_{{ $category->id }}"
                                class="block text-sm font-medium text-zinc-700 mb-1">
                                {{ $category->type->value === 'tahunan' ? 'Harga per Tahun' : 'Harga Satuan' }}
                            </label>
                            <div class="relative mt-1">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <span class="text-zinc-500 font-medium text-lg sm:text-xl">Rp</span>
                                </div>
                                <input type="text" inputmode="numeric" data-rupiah id="price_{{ $category->id }}"
                                    wire:model="prices.{{ $category->id }}"
                                    class="pl-14 py-3 sm:py-4 block w-full rounded-2xl border-2 border-zinc-200 bg-zinc-50/50 text-zinc-900 text-lg sm:text-xl font-bold focus:outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:bg-white transition-all shadow-sm @error('prices.' . $category->id) border-red-400 text-red-900 @enderror"
                                    placeholder="0" required>
                            </div>
                            @error('prices.' . $category->id)
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                            @if (session()->has('success_' . $category->id))
                                <p class="mt-1 text-xs text-brand-600 flex items-center gap-1">
                                    <svg class="size-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                                    </svg>
                                    {{ session('success_' . $category->id) }}
                                </p>
                            @endif
                        </div>

                        <button type="submit"
                            class="w-full py-2.5 px-4 border border-transparent rounded-xl shadow-sm text-sm font-semibold text-white bg-brand-600 hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-400 transition-all active:scale-[0.98] flex justify-center items-center gap-2"
                            wire:loading.attr="disabled" wire:target="updatePrice({{ $category->id }})">
                            <span wire:loading.remove wire:target="updatePrice({{ $category->id }})">Update Harga</span>
                            <span wire:loading wire:target="updatePrice({{ $category->id }})">Menyimpan...</span>
                        </button>
                    </form>
                </div>
            @empty
                <div class="md:col-span-2 bg-zinc-50 rounded-2xl border border-zinc-200 p-8 text-center">
                    <p class="text-zinc-500 text-sm">Belum ada kategori dengan harga tetap. Tambahkan kategori baru di atas.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Free-type categories (read-only, info only) --}}
    @if ($bebasCategories->count() > 0)
        <div>
            <h2 class="text-base font-semibold text-zinc-500 mb-3 flex items-center gap-2">
                <svg class="size-4 text-zinc-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                </svg>
                Kategori Nominal Bebas
            </h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach ($bebasCategories as $category)
                    <div class="group bg-zinc-50 border border-zinc-200 rounded-xl px-4 py-3 flex justify-between items-start gap-2">
                        <div class="flex flex-col gap-1">
                            <span class="text-sm font-semibold text-zinc-700">{{ $category->name }}</span>
                            <span class="text-xs text-zinc-400">Bebas — nominal diisi tiap transaksi</span>
                        </div>
                        <div class="flex items-center shrink-0 gap-1.5">
                            <button type="button" wire:click="editCategory({{ $category->id }})" title="Edit Kategori"
                                class="inline-flex items-center justify-center size-7 rounded-lg text-amber-600 bg-amber-50 hover:bg-amber-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                            </button>
                            <button type="button" wire:click="confirmDelete({{ $category->id }})" title="Hapus"
                                class="inline-flex items-center justify-center size-7 rounded-lg text-red-600 bg-red-50 hover:bg-red-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                </svg>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Edit category modal --}}
    @if ($showEditModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-sm" aria-modal="true">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg animate-in fade-in zoom-in-95 duration-200">
                <div class="px-5 py-4 border-b border-zinc-100 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-zinc-900">Edit Kategori Pendapatan</h3>
                    <button type="button" wire:click="$set('showEditModal', false)" class="text-zinc-400 hover:text-zinc-600 transition-colors">
                        <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                
                <form wire:submit.prevent="saveCategoryEdit" class="p-5 flex flex-col gap-4">
                    {{-- Category name --}}
                    <div class="flex flex-col gap-1.5">
                        <label class="text-sm font-semibold text-zinc-700">Nama Kategori <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="editCategoryName" placeholder="cth: Sewa Pelampung..."
                            class="w-full rounded-xl border-2 border-zinc-200 px-3.5 py-2.5 text-sm text-zinc-900 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors @error('editCategoryName') border-red-400 @enderror">
                        @error('editCategoryName') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    {{-- Category type --}}
                    <div class="flex flex-col gap-1.5">
                        <x-select-field
                            id="edit-category-type"
                            property="editCategoryType"
                            :seed="$editCategoryType"
                            :options="$typeOptions"
                            label="Tipe Kategori"
                            placeholder="Pilih tipe kategori"
                            :error="$errors->first('editCategoryType')" />
                        <p class="text-xs text-amber-600 mt-1">
                            <svg class="size-3.5 inline-block mr-1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            Mengubah tipe akan memengaruhi form input transaksi baru. Harga tidak akan terhapus namun bisa jadi tidak berlaku jika diubah ke Bebas.
                        </p>
                    </div>

                    {{-- Income account --}}
                    <x-select-field
                        id="edit-category-account"
                        property="editCategoryAccountId"
                        :seed="$editCategoryAccountId"
                        :options="$accountOptions"
                        label="Masuk ke Akun"
                        placeholder="Pilih akun pendapatan"
                        :error="$errors->first('editCategoryAccountId')" />

                    <div class="flex justify-end gap-3 mt-4 pt-4 border-t border-zinc-100">
                        <button type="button" wire:click="$set('showEditModal', false)" class="px-4 py-2 text-sm font-medium text-zinc-600 hover:text-zinc-900 bg-zinc-100 hover:bg-zinc-200 rounded-xl transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 text-sm font-semibold text-white bg-brand-600 hover:bg-brand-700 rounded-xl shadow-sm transition-colors flex items-center gap-2" wire:loading.attr="disabled" wire:target="saveCategoryEdit">
                            <span wire:loading.remove wire:target="saveCategoryEdit">Simpan Perubahan</span>
                            <span wire:loading wire:target="saveCategoryEdit">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Delete category confirmation modal --}}
    @if ($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-sm" aria-modal="true">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="p-5 flex flex-col items-center text-center gap-3">
                    <div class="size-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mb-1">
                        <svg class="size-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-zinc-900">Hapus Kategori?</h3>
                    <p class="text-sm text-zinc-500 leading-relaxed">
                        Yakin ingin menghapus kategori <span class="font-bold text-zinc-700">"{{ $deleteCategoryName }}"</span>?
                        <br><br>Data transaksi lama tidak akan hilang, namun kategori tidak akan bisa dihapus jika sudah pernah digunakan dalam transaksi.
                    </p>
                </div>
                
                <div class="p-4 bg-zinc-50 border-t border-zinc-100 flex justify-center gap-3">
                    <button type="button" wire:click="$set('showDeleteModal', false)" class="px-5 py-2.5 text-sm font-medium text-zinc-700 hover:text-zinc-900 bg-white border border-zinc-200 hover:bg-zinc-50 rounded-xl transition-colors shadow-sm">
                        Batal
                    </button>
                    <button type="button" wire:click="deleteCategory" class="px-5 py-2.5 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-xl shadow-sm transition-colors flex items-center gap-2" wire:loading.attr="disabled" wire:target="deleteCategory">
                        <span wire:loading.remove wire:target="deleteCategory">Ya, Hapus</span>
                        <span wire:loading wire:target="deleteCategory">Menghapus...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
