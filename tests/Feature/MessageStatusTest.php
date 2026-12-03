<?php

namespace Tests\Feature;

use App\Models\Broadcast;
use App\Models\Church;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Did my message go out?" — every list of messages must say so in words. */
class MessageStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $church = Church::create(['name' => 'COP Amsterdam', 'is_active' => true]);
        app()->instance('church', $church);
        app()->instance('church.id', $church->id);

        $this->admin = User::factory()->create(['church_id' => $church->id]);
        $this->admin->assignRole('church_admin');

        Broadcast::create([
            'church_id' => $church->id, 'created_by' => $this->admin->id,
            'title' => 'Picnic', 'subject' => 'Picnic', 'body' => 'Join us',
            'status' => 'failed', 'audience_type' => 'all_members',
        ]);
    }

    public function test_messages_list_names_each_status(): void
    {
        $props = $this->actingAs($this->admin)->get('/dashboard/communication/broadcasts')
            ->assertOk()->viewData('page')['props'];

        $this->assertSame('Failed', $props['broadcasts']['data'][0]['status_label']);
    }

    public function test_communication_overview_names_each_status(): void
    {
        $props = $this->actingAs($this->admin)->get('/dashboard/communication')
            ->assertOk()->viewData('page')['props'];

        $this->assertSame('Failed', $props['recent'][0]['status_label']);
    }
}
