<?php

namespace Tests\Feature;

use App\Filament\Resources\ClientResource\Pages\CreateClient;
use App\Filament\Resources\ClientResource\Pages\EditClient;
use App\Filament\Resources\ClientResource\Pages\ListClients;
use App\Filament\Resources\CoretaxAccountResource\Pages\ManageCoretaxAccounts;
use App\Filament\Resources\OssAccountResource\Pages\ManageOssAccounts;
use App\Models\Client;
use App\Models\CoretaxAccount;
use App\Models\OssAccount;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class OtherModulesStillWorkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function client(): Client
    {
        return Client::create(['name' => 'PT Contoh', 'type' => 'badan', 'npwp' => '0123456789012345', 'phone' => '08123456789']);
    }

    public function test_client_efin_column_is_gone_and_form_uses_new_label(): void
    {
        $this->assertFalse(Schema::hasColumn('clients', 'efin'));
        $this->assertTrue(Schema::hasColumn('clients', 'npwp'));

        Livewire::test(CreateClient::class)->assertFormFieldDoesNotExist('efin')->assertFormFieldExists('npwp')
            ->assertSee('NPWP/NIK')->assertDontSee('EFIN');
        Livewire::test(EditClient::class, ['record' => $this->client()->getKey()])
            ->assertFormFieldDoesNotExist('efin')->assertSee('NPWP/NIK');
        Livewire::test(ListClients::class)->assertSee('NPWP/NIK')->assertDontSee('EFIN');
    }

    public function test_coretax_password_is_encrypted_in_database_and_readable_in_model(): void
    {
        $client = $this->client();

        Livewire::test(ManageCoretaxAccounts::class)
            ->callAction('create', [
                'client_id' => $client->id, 'coretax_id' => '0123', 'password' => 'rahasia123', 'certificate_passphrase' => 'passphrase456',
            ])->assertHasNoActionErrors();

        $raw = DB::table('coretax_accounts')->first();
        $this->assertStringNotContainsString('rahasia123', $raw->password);
        $this->assertStringNotContainsString('passphrase456', $raw->certificate_passphrase);

        $account = CoretaxAccount::first();
        $this->assertSame('rahasia123', $account->password);
        $this->assertSame('passphrase456', $account->certificate_passphrase);

        // tabel tidak membocorkan password; modal edit/lihat terisi
        Livewire::test(ManageCoretaxAccounts::class)->assertSee('0123')->assertDontSee('rahasia123')->assertDontSee('passphrase456')
            ->mountTableAction('view', $account)->assertTableActionDataSet(['password' => 'rahasia123', 'certificate_passphrase' => 'passphrase456']);
    }

    public function test_oss_password_is_encrypted(): void
    {
        $client = $this->client();

        Livewire::test(ManageOssAccounts::class)
            ->callAction('create', ['client_id' => $client->id, 'email' => 'a@b.co', 'password' => 'oss-secret'])
            ->assertHasNoActionErrors();

        $this->assertStringNotContainsString('oss-secret', DB::table('oss_accounts')->value('password'));
        $this->assertSame('oss-secret', OssAccount::first()->password);
        Livewire::test(ManageOssAccounts::class)->assertSee('a@b.co')->assertDontSee('oss-secret');
    }

    public function test_deleting_client_removes_accounts(): void
    {
        $client = $this->client();
        $client->coretaxAccounts()->create(['coretax_id' => '1', 'password' => 'x', 'certificate_passphrase' => 'y']);
        $client->delete();
        $this->assertSame(0, CoretaxAccount::count());
    }

    public function test_odd_folder_query_param_does_not_break_page(): void
    {
        config(['app.env' => 'local']);
        $this->get('/admin/archive-spt?folder=abc')->assertStatus(200);
    }
}
