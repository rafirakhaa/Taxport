<?php

namespace Tests\Feature;

use App\Filament\Resources\ArchiveLegalitasResource\Pages\ManageArchiveLegalitas;
use App\Filament\Resources\ArchiveSptResource\Pages\ManageArchiveSpt;
use App\Models\ArchiveFile;
use App\Models\ArchiveFolder;
use App\Models\User;
use App\Support\ArchiveException;
use App\Support\ArchiveService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ArchiveFileManagerTest extends TestCase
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

    /** Buat file fisik + record langsung (tanpa lewat UI). */
    private function makeFile(ArchiveFolder $folder, string $name = 'SPT.pdf'): ArchiveFile
    {
        $path = $folder->directory() . '/' . uniqid() . '.pdf';
        Storage::disk(ArchiveFolder::DISK)->put($path, '%PDF-1.4 isi');

        return $folder->files()->create(['name' => $name, 'path' => $path, 'size' => 12, 'mime_type' => 'application/pdf']);
    }

    /* ---------- Folder bertingkat lewat UI ---------- */

    public function test_nested_folders_are_created_inside_the_open_folder(): void
    {
        $page = Livewire::test(ManageArchiveSpt::class)
            ->callAction('createFolder', ['name' => '2025'])
            ->assertHasNoActionErrors();

        $year = ArchiveFolder::firstWhere('name', '2025');
        $this->assertNull($year->parent_id);
        $this->assertSame('spt', $year->type);

        $page->set('folderId', $year->id)
            ->callAction('createFolder', ['name' => 'PT ABC'])
            ->assertHasNoActionErrors();

        $company = ArchiveFolder::firstWhere('name', 'PT ABC');
        $this->assertSame($year->id, $company->parent_id);

        $page->set('folderId', $company->id)
            ->callAction('createFolder', ['name' => 'SPT Tahunan'])
            ->assertHasNoActionErrors();

        $annual = ArchiveFolder::firstWhere('name', 'SPT Tahunan');
        $this->assertSame($company->id, $annual->parent_id);

        // breadcrumb mencerminkan lokasi
        $page->set('folderId', $annual->id);
        $this->assertSame(['2025', 'PT ABC', 'SPT Tahunan'], array_column($this->spt()->trail($annual->id), 'name'));
    }

    public function test_duplicate_folder_name_in_same_parent_is_rejected_but_allowed_elsewhere(): void
    {
        $a = $this->spt()->createFolder(null, '2025');
        $b = $this->spt()->createFolder(null, '2026');
        $this->spt()->createFolder($a->id, 'PT ABC');

        Livewire::test(ManageArchiveSpt::class)
            ->set('folderId', $a->id)
            ->callAction('createFolder', ['name' => 'pt abc'])
            ->assertHasActionErrors(['name']);

        // nama yang sama di folder induk lain boleh
        Livewire::test(ManageArchiveSpt::class)
            ->set('folderId', $b->id)
            ->callAction('createFolder', ['name' => 'PT ABC'])
            ->assertHasNoActionErrors();
    }

    public function test_folder_name_cannot_contain_path_separators(): void
    {
        $this->expectException(ArchiveException::class);
        $this->spt()->createFolder(null, '../etc');
    }

    /* ---------- Isolasi kategori ---------- */

    public function test_folders_of_one_category_do_not_appear_in_another(): void
    {
        $this->spt()->createFolder(null, 'Hanya SPT');

        Livewire::test(ManageArchiveSpt::class)->assertSee('Hanya SPT');
        Livewire::test(ManageArchiveLegalitas::class)->assertDontSee('Hanya SPT');

        // dan tidak bisa dibuka lewat id dari kategori lain
        $folder = ArchiveFolder::firstWhere('name', 'Hanya SPT');
        $this->assertNull((new ArchiveService(ArchiveFolder::TYPE_LEGALITAS))->findFolder($folder->id));
        Livewire::test(ManageArchiveLegalitas::class)->set('folderId', $folder->id)->assertSet('folderId', null);
    }

    /* ---------- Upload ---------- */

    public function test_pdf_is_uploaded_to_the_open_folder_only(): void
    {
        $a = $this->spt()->createFolder(null, 'A');
        $b = $this->spt()->createFolder(null, 'B');

        Livewire::test(ManageArchiveSpt::class)
            ->set('folderId', $a->id)
            ->callAction('uploadFiles', ['files' => [UploadedFile::fake()->create('SPT Tahunan 2025.pdf', 200, 'application/pdf')]])
            ->assertHasNoActionErrors();

        $file = ArchiveFile::first();
        $this->assertSame($a->id, $file->archive_folder_id);
        $this->assertSame('SPT Tahunan 2025.pdf', $file->name);       // nama asli ditampilkan
        $this->assertStringStartsWith($a->directory() . '/', $file->path);
        $this->assertNotSame($file->name, basename($file->path));      // nama fisik unik
        Storage::disk(ArchiveFolder::DISK)->assertExists($file->path);
        $this->assertSame(0, $b->files()->count());
    }

    public function test_invalid_file_type_is_rejected(): void
    {
        $a = $this->spt()->createFolder(null, 'A');

        Livewire::test(ManageArchiveSpt::class)
            ->set('folderId', $a->id)
            ->callAction('uploadFiles', ['files' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')]])
            ->assertHasActionErrors();

        $this->assertSame(0, ArchiveFile::count());
    }

    public function test_file_over_size_limit_is_rejected(): void
    {
        $a = $this->spt()->createFolder(null, 'A');

        Livewire::test(ManageArchiveSpt::class)
            ->set('folderId', $a->id)
            ->callAction('uploadFiles', ['files' => [UploadedFile::fake()->create('besar.pdf', 11000, 'application/pdf')]])
            ->assertHasActionErrors();

        $this->assertSame(0, ArchiveFile::count());
    }

    public function test_upload_is_disabled_at_root(): void
    {
        Livewire::test(ManageArchiveSpt::class)->assertActionDisabled('uploadFiles');
    }

    public function test_failed_upload_leaves_no_orphan_file(): void
    {
        $folder = $this->spt()->createFolder(null, 'A');
        $path = $folder->directory() . '/orphan.pdf';
        Storage::disk(ArchiveFolder::DISK)->put($path, 'x');

        try {
            // path di luar folder tujuan -> ditolak, file fisik dibuang
            $this->spt()->storeFiles($folder, ['archive/spt/9999/orphan.pdf', $path]);
            $this->fail('Seharusnya melempar ArchiveException');
        } catch (ArchiveException) {
        }

        $this->assertSame(0, ArchiveFile::count());
        Storage::disk(ArchiveFolder::DISK)->assertMissing($path);
    }

    /* ---------- Rename / pindah / hapus file ---------- */

    public function test_rename_file_keeps_extension(): void
    {
        $folder = $this->spt()->createFolder(null, 'A');
        $file = $this->makeFile($folder, 'lama.pdf');

        Livewire::test(ManageArchiveSpt::class)
            ->callAction('renameFile', ['name' => 'Baru'], ['id' => $file->id])
            ->assertHasNoActionErrors();

        $this->assertSame('Baru.pdf', $file->fresh()->name);
    }

    public function test_move_file_moves_physical_file_and_updates_path(): void
    {
        $a = $this->spt()->createFolder(null, 'A');
        $b = $this->spt()->createFolder(null, 'B');
        $file = $this->makeFile($a);
        $old = $file->path;

        Livewire::test(ManageArchiveSpt::class)
            ->callAction('moveFile', ['destination' => $b->id], ['id' => $file->id])
            ->assertHasNoActionErrors();

        $file->refresh();
        $this->assertSame($b->id, $file->archive_folder_id);
        $this->assertStringStartsWith($b->directory() . '/', $file->path);
        Storage::disk(ArchiveFolder::DISK)->assertMissing($old);
        Storage::disk(ArchiveFolder::DISK)->assertExists($file->path);
    }

    public function test_cannot_move_file_to_folder_of_another_category(): void
    {
        $a = $this->spt()->createFolder(null, 'A');
        $legal = (new ArchiveService(ArchiveFolder::TYPE_LEGALITAS))->createFolder(null, 'L');
        $file = $this->makeFile($a);

        $this->expectException(ArchiveException::class);
        $this->spt()->moveFile($file, $legal->id);
    }

    public function test_delete_file_removes_record_and_physical_file(): void
    {
        $folder = $this->spt()->createFolder(null, 'A');
        $file = $this->makeFile($folder);

        Livewire::test(ManageArchiveSpt::class)
            ->callAction('deleteFile', arguments: ['id' => $file->id])
            ->assertHasNoActionErrors();

        $this->assertSame(0, ArchiveFile::count());
        Storage::disk(ArchiveFolder::DISK)->assertMissing($file->path);
    }

    /* ---------- Rename / pindah / hapus folder ---------- */

    public function test_folder_cannot_be_moved_into_itself_or_descendant(): void
    {
        $a = $this->spt()->createFolder(null, 'A');
        $b = $this->spt()->createFolder($a->id, 'B');
        $c = $this->spt()->createFolder($b->id, 'C');

        foreach ([$a->id, $b->id, $c->id] as $target) {
            try {
                $this->spt()->moveFolder($a, $target);
                $this->fail("Seharusnya ditolak: pindah A ke {$target}");
            } catch (ArchiveException) {
            }
        }

        $this->assertNull($a->fresh()->parent_id);

        // pindah yang valid
        $other = $this->spt()->createFolder(null, 'Lain');
        $this->spt()->moveFolder($c, $other->id);
        $this->assertSame($other->id, $c->fresh()->parent_id);

        // pilihan tujuan tidak memuat folder itu sendiri maupun keturunannya
        $options = $this->spt()->moveTargets($a);
        $this->assertArrayNotHasKey($a->id, $options);
        $this->assertArrayNotHasKey($b->id, $options);
        $this->assertArrayHasKey($other->id, $options);
    }

    public function test_move_folder_through_ui_and_to_root(): void
    {
        $a = $this->spt()->createFolder(null, 'A');
        $b = $this->spt()->createFolder($a->id, 'B');

        Livewire::test(ManageArchiveSpt::class)
            ->callAction('moveFolder', ['destination' => 'root'], ['id' => $b->id])
            ->assertHasNoActionErrors();

        $this->assertNull($b->fresh()->parent_id);
    }

    public function test_rename_folder(): void
    {
        $a = $this->spt()->createFolder(null, 'A');

        Livewire::test(ManageArchiveSpt::class)
            ->callAction('renameFolder', ['name' => 'Baru'], ['id' => $a->id])
            ->assertHasNoActionErrors();

        $this->assertSame('Baru', $a->fresh()->name);
    }

    public function test_non_empty_folder_requires_explicit_confirmation_to_delete(): void
    {
        $a = $this->spt()->createFolder(null, 'A');
        $b = $this->spt()->createFolder($a->id, 'B');
        $file = $this->makeFile($b);

        // tanpa centang: ditolak, tidak ada yang terhapus
        Livewire::test(ManageArchiveSpt::class)
            ->callAction('deleteFolder', ['recursive' => false], ['id' => $a->id])
            ->assertHasActionErrors();

        $this->assertNotNull($a->fresh());
        Storage::disk(ArchiveFolder::DISK)->assertExists($file->path);

        // service juga menolak tanpa flag rekursif
        try {
            $this->spt()->deleteFolder($a->fresh(), false);
            $this->fail('Seharusnya ditolak');
        } catch (ArchiveException) {
        }

        // dengan konfirmasi: semua terhapus, termasuk file fisik di sub-folder
        Livewire::test(ManageArchiveSpt::class)
            ->callAction('deleteFolder', ['recursive' => true], ['id' => $a->id])
            ->assertHasNoActionErrors();

        $this->assertSame(0, ArchiveFolder::count());
        $this->assertSame(0, ArchiveFile::count());
        Storage::disk(ArchiveFolder::DISK)->assertMissing($file->path);
    }

    public function test_empty_folder_deletes_without_checkbox(): void
    {
        $a = $this->spt()->createFolder(null, 'Kosong');

        Livewire::test(ManageArchiveSpt::class)
            ->callAction('deleteFolder', arguments: ['id' => $a->id])
            ->assertHasNoActionErrors();

        $this->assertSame(0, ArchiveFolder::count());
    }

    public function test_deleting_open_folder_moves_user_to_parent(): void
    {
        $a = $this->spt()->createFolder(null, 'A');
        $b = $this->spt()->createFolder($a->id, 'B');

        Livewire::test(ManageArchiveSpt::class)
            ->set('folderId', $b->id)
            ->callAction('deleteFolder', arguments: ['id' => $b->id])
            ->assertSet('folderId', $a->id);
    }

    /* ---------- Pencarian & sorting ---------- */

    public function test_search_in_current_folder_and_across_archive(): void
    {
        $a = $this->spt()->createFolder(null, '2025');
        $b = $this->spt()->createFolder($a->id, 'PT ABC');
        $this->makeFile($b, 'Bukti Penerimaan.pdf');
        $this->makeFile($b, 'SPT Tahunan.pdf');

        // di folder utama, pencarian file tidak menembus subfolder
        $local = $this->spt()->browse(null, 'Bukti', false);
        $this->assertCount(0, $local['files']);

        // cari di seluruh archive: ketemu + menunjukkan lokasi
        $all = $this->spt()->browse(null, 'Bukti', true);
        $this->assertCount(1, $all['files']);
        $this->assertSame('2025 / PT ABC', $all['files'][0]['path']);

        // wildcard tidak bocor
        $this->assertCount(0, $this->spt()->browse(null, '%', true)['files']);

        // pencarian tidak menembus kategori lain
        $legal = new ArchiveService(ArchiveFolder::TYPE_LEGALITAS);
        $this->assertCount(0, $legal->browse(null, 'Bukti', true)['files']);
    }

    public function test_sorting_files_by_size(): void
    {
        $a = $this->spt()->createFolder(null, 'A');
        $small = $this->makeFile($a, 'a.pdf');
        $big = $this->makeFile($a, 'b.pdf');
        $big->update(['size' => 5000]);

        $asc = $this->spt()->browse($a, '', false, 'size', 'asc')['files']->pluck('name')->all();
        $desc = $this->spt()->browse($a, '', false, 'size', 'desc')['files']->pluck('name')->all();

        $this->assertSame(['a.pdf', 'b.pdf'], $asc);
        $this->assertSame(['b.pdf', 'a.pdf'], $desc);
    }

    /* ---------- Download / preview (private) ---------- */

    public function test_download_and_preview_require_login(): void
    {
        $file = $this->makeFile($this->spt()->createFolder(null, 'A'));
        auth()->logout();

        $this->get(route('archive.files.download', $file))->assertRedirect();
        $this->get(route('archive.files.preview', $file))->assertRedirect();
    }

    public function test_download_returns_file_with_original_name(): void
    {
        $file = $this->makeFile($this->spt()->createFolder(null, 'A'), 'Bukti Penerimaan.pdf');

        $response = $this->get(route('archive.files.download', $file))->assertOk();
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Bukti Penerimaan.pdf', $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function test_pdf_preview_is_inline_but_other_types_are_always_attachment(): void
    {
        $folder = $this->spt()->createFolder(null, 'A');
        $pdf = $this->makeFile($folder, 'a.pdf');
        $doc = $this->makeFile($folder, 'a.docx');

        $this->assertStringContainsString('inline', $this->get(route('archive.files.preview', $pdf))->headers->get('Content-Disposition'));
        $this->assertStringContainsString('attachment', $this->get(route('archive.files.preview', $doc))->headers->get('Content-Disposition'));
    }

    public function test_missing_physical_file_returns_404(): void
    {
        $file = $this->makeFile($this->spt()->createFolder(null, 'A'));
        Storage::disk(ArchiveFolder::DISK)->delete($file->path);

        $this->get(route('archive.files.download', $file))->assertNotFound();
    }

    public function test_files_are_not_publicly_reachable(): void
    {
        $file = $this->makeFile($this->spt()->createFolder(null, 'A'));

        // disk private: tidak ada URL publik yang bisa dibuat untuk file ini
        $this->assertFalse(config('filesystems.disks.' . ArchiveFolder::DISK . '.visibility') === 'public');
        $this->assertStringStartsWith('archive/', $file->path);
    }
}
