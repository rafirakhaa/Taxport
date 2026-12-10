<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ArchiveIdentitasResource;
use App\Filament\Resources\ArchiveLegalitasResource;
use App\Filament\Resources\ArchiveSptResource;
use App\Filament\Resources\ClientResource;
use App\Filament\Resources\CoretaxAccountResource;
use App\Filament\Resources\OssAccountResource;
use App\Models\ArchiveFile;
use App\Models\Client;
use App\Models\CoretaxAccount;
use App\Models\OssAccount;
use App\Models\TaxAgenda;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Livewire\Attributes\Locked;

class StatsOverview extends Widget
{
    protected static string $view = 'filament.taxport.overview';

    protected int | string | array $columnSpan = 'full';

    // Livewire mengubah tanggal terpilih melalui tindakan kalender yang memvalidasi input.
    #[Locked]
    public string $selectedDate;

    // ID agenda yang diedit ditetapkan saat formulir dibuka di server.
    #[Locked]
    public ?int $editing = null;

    public string $title = '';

    public string $dueDate = '';

    public string $clientId = '';

    public bool $formOpen = false;

    public function mount(): void
    {
        $this->selectedDate = today()->toDateString();
    }

    // Mulai dari hari pertama agar perpindahan dari tanggal 29–31 tidak melompati bulan.
    public function stepMonth(int $step): void
    {
        abort_unless(in_array($step, [-1, 1], true), 422);
        $this->selectedDate = CarbonImmutable::parse($this->selectedDate)
            ->startOfMonth()->addMonths($step)->toDateString();
    }

    public function selectDate(string $date): void
    {
        validator(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->validate();
        $this->selectedDate = $date;
    }

    // Formulir baru memakai tanggal terpilih. Formulir edit memuat agenda dari basis data.
    public function openAgenda(?int $id = null): void
    {
        $this->authorizeAgenda();
        $agenda = $id === null ? null : TaxAgenda::findOrFail($id);
        $this->editing = $agenda?->id;
        $this->title = $agenda?->title ?? '';
        $this->dueDate = $agenda?->due_date ?? $this->selectedDate;
        $this->clientId = (string) ($agenda?->client_id ?? '');
        $this->resetValidation();
        $this->formOpen = true;
    }

    // Validasi dilakukan sebelum menyimpan. Setelah itu kalender mengikuti tanggal hasil simpan.
    public function saveAgenda(): void
    {
        $this->authorizeAgenda();
        $this->title = trim($this->title);
        $fields = $this->validate([
            'title' => 'required|string|max:160',
            'dueDate' => 'required|date_format:Y-m-d',
            'clientId' => 'nullable|integer|exists:clients,id',
        ]);

        $agenda = $this->editing === null ? new TaxAgenda() : TaxAgenda::findOrFail($this->editing);
        $agenda->fill([
            'title' => $fields['title'],
            'due_date' => $fields['dueDate'],
            'client_id' => filled($fields['clientId']) ? $fields['clientId'] : null,
        ])->save();
        $this->selectedDate = $fields['dueDate'];
        $this->formOpen = false;
    }

    // Terima status tujuan agar klik ulang pada tindakan yang sama tidak membalik status.
    public function setCompleted(int $id, bool $completed): void
    {
        $this->authorizeAgenda();
        TaxAgenda::findOrFail($id)->update(['completed' => $completed]);
    }

    public function deleteAgenda(int $id): void
    {
        $this->authorizeAgenda();
        TaxAgenda::findOrFail($id)->delete();
    }

    // Siapkan angka ringkasan, penanda tanggal per bulan, dan daftar agenda tanggal terpilih.
    protected function getViewData(): array
    {
        $month = CarbonImmutable::parse($this->selectedDate)->locale('id')->startOfMonth();
        $total = Client::count();

        return [
            'metrics' => [
                ['Klien terdaftar', $total, ClientResource::getUrl()],
                ['Akun Coretax', CoretaxAccount::count(), CoretaxAccountResource::getUrl()],
                ['Akun OSS', OssAccount::count(), OssAccountResource::getUrl()],
                ['Berkas arsip', ArchiveFile::count(), null],
            ],
            'month' => $month,
            'selectedLabel' => CarbonImmutable::parse($this->selectedDate)->locale('id')->isoFormat('D MMMM YYYY'),
            'daysWithAgenda' => TaxAgenda::query()->whereBetween('due_date', [$month->toDateString(), $month->endOfMonth()->toDateString()])
                ->distinct()->pluck('due_date')->all(),
            'agendas' => TaxAgenda::query()->with('client:id,name')->where('due_date', $this->selectedDate)->orderBy('completed')->orderBy('id')->get(),
            // Ambil opsi klien hanya saat formulir terbuka.
            'clients' => $this->formOpen ? Client::orderBy('name')->get(['id', 'name']) : collect(),
            'recentClients' => Client::latest('id')->limit(4)->get(['id', 'name', 'email', 'type']),
            // Hitung klien unik yang memiliki Coretax atau OSS, termasuk yang memiliki keduanya.
            'coverage' => $total ? (int) round(100 * Client::where(fn ($query) => $query->has('coretaxAccounts')->orHas('ossAccounts'))->count() / $total) : 0,
            'clientUrl' => ClientResource::getUrl(),
            'archives' => [ArchiveSptResource::class, ArchiveLegalitasResource::class, ArchiveIdentitasResource::class],
        ];
    }

    // Perubahan agenda memerlukan sesi pengguna panel Filament.
    private function authorizeAgenda(): void
    {
        abort_unless(Filament::auth()->check(), 403);
    }
}
