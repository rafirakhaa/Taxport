<?php

namespace Tests\Feature;

use App\Filament\Resources\ArchiveSptResource\Pages\ManageArchiveSpt;
use App\Models\ArchiveFolder;
use App\Models\User;
use App\Support\ArchiveService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ArchiveRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(ArchiveFolder::DISK);
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function spt(): ArchiveService
    {
        return new ArchiveService(ArchiveFolder::TYPE_SPT);
    }

    public function test_root_empty_state(): void
    {
        Livewire::test(ManageArchiveSpt::class)
            ->assertSee('Archive SPT')
            ->assertSee('Kelola dan arsipkan dokumen SPT klien secara terstruktur.')
            ->assertSee('Belum ada folder')
            ->assertSee('Buat Folder Pertama')
            ->assertSee('Folder Baru')
            ->assertSee('Upload File');
    }

    public function test_breadcrumb_grid_and_list_render(): void
    {
        $y = $this->spt()->createFolder(null, '2025');
        $c = $this->spt()->createFolder($y->id, 'PT ABC');
        $this->spt()->createFolder($c->id, 'SPT Tahunan');
        $c->files()->create(['name' => 'Rekap.pdf', 'path' => $c->directory() . '/x.pdf', 'size' => 2048, 'mime_type' => 'application/pdf']);

        $page = Livewire::test(ManageArchiveSpt::class)->set('folderId', $c->id);

        $page->assertSee('Archive SPT')->assertSee('2025')->assertSee('PT ABC')
            ->assertSee('SPT Tahunan')->assertSee('Rekap.pdf')->assertSee('2 KB')
            ->assertSee('Ganti nama')->assertSee('Pindahkan')->assertSee('Lihat');

        $page->call('setViewMode', 'list')->assertSet('viewMode', 'list')
            ->assertSee('Rekap.pdf')->assertSee('Diperbarui')->assertSee('Jenis');

        // klik breadcrumb / folder
        $page->call('openFolder', null)->assertSet('folderId', null)->assertSee('2025')->assertDontSee('Rekap.pdf');
        $page->call('openFolder', $y->id)->assertSet('folderId', $y->id)->assertSee('PT ABC');
    }

    public function test_empty_folder_and_search_states(): void
    {
        $a = $this->spt()->createFolder(null, 'Kosong');

        Livewire::test(ManageArchiveSpt::class)->set('folderId', $a->id)
            ->assertSee('Folder ini masih kosong')
            ->set('search', 'zzz')->assertSee('Tidak ada hasil');
    }

    public function test_search_all_shows_location(): void
    {
        $y = $this->spt()->createFolder(null, '2025');
        $this->spt()->createFolder($y->id, 'PT Unik');

        Livewire::test(ManageArchiveSpt::class)
            ->set('search', 'Unik')->assertDontSee('PT Unik')
            ->set('searchAll', true)->assertSee('PT Unik')->assertSee('2025');
    }

    public function test_modal_actions_are_prefilled_from_arguments(): void
    {
        $a = $this->spt()->createFolder(null, 'A');
        $b = $this->spt()->createFolder($a->id, 'B');
        $file = $a->files()->create(['name' => 'lama.pdf', 'path' => $a->directory() . '/x.pdf', 'size' => 1, 'mime_type' => 'application/pdf']);

        Livewire::test(ManageArchiveSpt::class)
            ->mountAction('renameFolder', ['id' => $b->id])
            ->assertActionDataSet(['name' => 'B']);

        Livewire::test(ManageArchiveSpt::class)
            ->mountAction('renameFile', ['id' => $file->id])
            ->assertActionDataSet(['name' => 'lama']);

        Livewire::test(ManageArchiveSpt::class)
            ->mountAction('moveFolder', ['id' => $b->id])
            ->assertActionDataSet(['destination' => $a->id]);

        Livewire::test(ManageArchiveSpt::class)
            ->mountAction('deleteFolder', ['id' => $a->id])
            ->assertSee('1 sub-folder dan 1 file');
    }

    public function test_full_http_page_loads(): void
    {
        config(['app.env' => 'local']); // izinkan panel untuk user tanpa FilamentUser

        $this->spt()->createFolder(null, '2025');

        $this->get('/admin/archive-spt')->assertOk()->assertSee('Archive SPT')->assertSee('2025');
        $this->get('/admin/archive-legalitas')->assertOk();
        $this->get('/admin/archive-dokumen-identitas')->assertOk();
        $this->get('/admin/archive-spt?folder=999999')->assertOk(); // id tidak ada: tidak error
    }
}
