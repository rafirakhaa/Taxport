<x-filament-widgets::widget>
    {{-- Angka ringkasan berasal dari query widget. Tautan membuka resource Filament terkait. --}}
    <div class="tp-metrics" aria-label="Ringkasan Taxport">
        @foreach ($metrics as [$label, $value, $url])
            @if ($url)
                <a class="tp-metric" href="{{ $url }}">
                    <span>{{ $label }}</span><strong>{{ number_format($value, 0, ',', '.') }}</strong>
                </a>
            @else
                <div class="tp-metric">
                    <span>{{ $label }}</span><strong>{{ number_format($value, 0, ',', '.') }}</strong>
                </div>
            @endif
        @endforeach
    </div>

    <div class="tp-dashboard">
        <x-filament::section class="tp-calendar">
            <x-slot name="heading">Kalender Tenggat</x-slot>
            <x-slot name="headerEnd">
                <x-filament::button wire:click="openAgenda" size="sm">Agenda Baru</x-filament::button>
            </x-slot>
            <div class="tp-month">
                <x-filament::icon-button icon="heroicon-m-chevron-left" label="Bulan sebelumnya" wire:click="stepMonth(-1)" />
                <strong>{{ $month->isoFormat('MMMM YYYY') }}</strong>
                <x-filament::icon-button icon="heroicon-m-chevron-right" label="Bulan berikutnya" wire:click="stepMonth(1)" />
            </div>
            {{-- Posisi kalender dimulai dari Senin. Angka tanggal dan penanda berasal dari bulan terpilih. --}}
            <div class="tp-days" aria-label="Tanggal agenda">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day)
                    <span aria-hidden="true">{{ $day }}</span>
                @endforeach
                @for ($i = 1; $i < $month->dayOfWeekIso; $i++)
                    <span aria-hidden="true"></span>
                @endfor
                @for ($i = 0; $i < $month->daysInMonth; $i++)
                    @php
                        $day = $month->addDays($i);
                        $key = $day->toDateString();
                        $hasAgenda = in_array($key, $daysWithAgenda, true);
                    @endphp
                    <button type="button" wire:key="calendar-{{ $key }}" wire:click="selectDate('{{ $key }}')"
                        aria-label="{{ $day->isoFormat('D MMMM YYYY') }}{{ $hasAgenda ? ', ada agenda' : '' }}"
                        aria-pressed="{{ $key === $selectedDate ? 'true' : 'false' }}"
                        class="{{ $hasAgenda ? 'tp-has-agenda' : '' }}">{{ $day->day }}</button>
                @endfor
            </div>
            {{-- Formulir yang sama dipakai saat membuat dan mengubah agenda. Kolom klien opsional. --}}
            @if ($formOpen)
                <form class="tp-form" wire:submit="saveAgenda">
                    <label for="tp-title">Judul Agenda</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="tp-title" type="text" wire:model="title" maxlength="160" required />
                    </x-filament::input.wrapper>
                    @error('title') <p role="alert">{{ $message }}</p> @enderror
                    <label for="tp-date">Tanggal Tenggat</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="tp-date" type="date" wire:model="dueDate" required />
                    </x-filament::input.wrapper>
                    @error('dueDate') <p role="alert">{{ $message }}</p> @enderror
                    <label for="tp-client">Klien</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select id="tp-client" wire:model="clientId">
                            <option value="">Agenda kantor</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                    @error('clientId') <p role="alert">{{ $message }}</p> @enderror
                    <div class="tp-actions">
                        <x-filament::button type="submit" size="sm">Simpan</x-filament::button>
                        <x-filament::button wire:click="$set('formOpen', false)" color="gray" size="sm">Batal</x-filament::button>
                    </div>
                </form>
            @endif
            {{-- Daftar mengikuti tanggal terpilih. Aksi diteruskan ke metode Livewire pada widget. --}}
            <div class="tp-agendas">
                <h3>{{ $selectedLabel }}</h3>
                @forelse ($agendas as $agenda)
                    <article wire:key="agenda-{{ $agenda->id }}">
                        <div>
                            <strong>{{ $agenda->title }}</strong>
                            <small>{{ $agenda->client?->name ?? 'Agenda kantor' }} · {{ $agenda->completed ? 'Selesai' : 'Terjadwal' }}</small>
                        </div>
                        <div class="tp-actions">
                            <x-filament::button wire:click="setCompleted({{ $agenda->id }}, {{ $agenda->completed ? 'false' : 'true' }})" size="sm" color="gray">
                                {{ $agenda->completed ? 'Buka lagi' : 'Selesaikan' }}
                            </x-filament::button>
                            <x-filament::button wire:click="openAgenda({{ $agenda->id }})" size="sm" color="gray">Ubah</x-filament::button>
                            <x-filament::button wire:click="deleteAgenda({{ $agenda->id }})" wire:confirm="Hapus agenda ini?" size="sm" color="danger" outlined>Hapus</x-filament::button>
                        </div>
                    </article>
                @empty
                    <p>Belum ada agenda pada tanggal ini.</p>
                @endforelse
            </div>
        </x-filament::section>

        {{-- Cakupan akun dihitung per klien. Pintasan arsip mengikuti izin resource. --}}
        <div class="tp-stack">
            <x-filament::section>
                <x-slot name="heading">Cakupan Akun Klien</x-slot>
                <div class="tp-coverage">
                    <strong>{{ $coverage }}%</strong>
                    <p>Klien dengan akun Coretax atau OSS tercatat.</p>
                    <progress max="100" value="{{ $coverage }}" aria-label="Cakupan akun klien">{{ $coverage }}%</progress>
                </div>
            </x-filament::section>
            <x-filament::section>
                <x-slot name="heading">Akses Cepat Arsip</x-slot>
                <div class="tp-links">
                    @foreach ($archives as $resource)
                        @if ($resource::canViewAny())
                            <a href="{{ $resource::getUrl() }}">{{ $resource::getNavigationLabel() }} <span aria-hidden="true">↗</span></a>
                        @endif
                    @endforeach
                </div>
            </x-filament::section>
        </div>
    </div>

    {{-- Empat klien terbaru ditampilkan dari hasil query widget. --}}
    <x-filament::section class="tp-recent">
        <x-slot name="heading">Klien Terbaru</x-slot>
        <x-slot name="headerEnd">
            <x-filament::button tag="a" :href="$clientUrl" color="gray" size="sm">Lihat Semua Klien</x-filament::button>
        </x-slot>
        <div class="tp-table">
            <table>
                <thead><tr><th scope="col">Nama Klien</th><th scope="col">Email</th><th scope="col">Jenis Wajib Pajak</th></tr></thead>
                <tbody>
                    @forelse ($recentClients as $client)
                        <tr><td>{{ $client->name }}</td><td>{{ $client->email ?: '—' }}</td><td>{{ $client->type === 'badan' ? 'Badan Usaha' : 'Perorangan' }}</td></tr>
                    @empty
                        <tr><td colspan="3">Belum ada klien terdaftar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
