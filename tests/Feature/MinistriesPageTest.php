<?php

namespace Tests\Feature;

use App\Enums\DepartmentVisibility;
use App\Models\Church;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The public Ministries page shows each ministry as a photo card. The photo is
 * the department's cover image, uploaded in Dashboard → Departments → Edit
 * through App\Support\CoverImage like event and announcement images.
 */
class MinistriesPageTest extends TestCase
{
    use RefreshDatabase;

    private Church $church;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('public');

        $this->church = Church::create(['name' => 'COP Amsterdam', 'is_active' => true]);
        app()->instance('church', $this->church);
        app()->instance('church.id', $this->church->id);
    }

    private function department(string $name, array $extra = []): Department
    {
        return Department::create(array_merge([
            'church_id'  => $this->church->id,
            'name'       => $name,
            'is_active'  => true,
            'visibility' => DepartmentVisibility::PUBLIC,
        ], $extra));
    }

    /** A real 1x1 PNG over real bytes, so content checks run as in production. */
    private function png(string $name = 'group.png'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='
        ));

        return new UploadedFile($path, $name, null, null, true);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['church_id' => $this->church->id]);
        $admin->assignRole('church_admin');

        return $admin;
    }

    public function test_the_page_sends_each_ministry_with_its_photo_and_link(): void
    {
        $this->department('Women\'s Ministry', ['cover_image' => 'https://example.test/storage/department-images/w.jpg']);
        $this->department('Youth Ministry');
        $this->department('Hidden Team', ['visibility' => DepartmentVisibility::PRIVATE]);

        $this->get('/ministries')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Public/Ministries')
            ->has('ministries', 2)
            ->where('ministries.0.name', 'Women\'s Ministry')
            ->where('ministries.0.image', 'https://example.test/storage/department-images/w.jpg')
            ->where('ministries.0.link', null)
            // Youth has a page of its own, so its card goes there.
            ->where('ministries.1.name', 'Youth Ministry')
            ->where('ministries.1.image', null)
            ->where('ministries.1.link', '/ministries/youth'));
    }

    public function test_an_admin_can_add_a_card_photo_to_a_ministry(): void
    {
        $dept = $this->department('Men\'s Ministry');

        $this->actingAs($this->admin())
            ->post("/dashboard/departments/{$dept->id}", [
                '_method'     => 'put',
                'name'        => 'Men\'s Ministry',
                'is_active'   => true,
                'cover_image' => $this->png(),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $url = $dept->fresh()->cover_image;
        $this->assertNotNull($url);
        $this->assertStringContainsString('/storage/department-images/', $url);
        Storage::disk('public')->assertExists('department-images/' . basename($url));
    }

    public function test_replacing_and_removing_the_photo_deletes_the_old_file(): void
    {
        $dept  = $this->department('Choir');
        $admin = $this->admin();

        $this->actingAs($admin)->post("/dashboard/departments/{$dept->id}", [
            '_method' => 'put', 'name' => 'Choir', 'is_active' => true, 'cover_image' => $this->png('a.png'),
        ]);
        $first = basename($dept->fresh()->cover_image);

        $this->actingAs($admin)->post("/dashboard/departments/{$dept->id}", [
            '_method' => 'put', 'name' => 'Choir', 'is_active' => true, 'cover_image' => $this->png('b.png'),
        ]);
        $second = basename($dept->fresh()->cover_image);

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing('department-images/' . $first);

        $this->actingAs($admin)->put("/dashboard/departments/{$dept->id}", [
            'name' => 'Choir', 'is_active' => true, 'remove_cover_image' => true,
        ]);

        $this->assertNull($dept->fresh()->cover_image);
        Storage::disk('public')->assertMissing('department-images/' . $second);
    }

    public function test_saving_without_touching_the_photo_keeps_it(): void
    {
        $dept = $this->department('Ushers', ['cover_image' => 'https://example.test/storage/department-images/u.jpg']);

        $this->actingAs($this->admin())->put("/dashboard/departments/{$dept->id}", [
            'name' => 'Ushers & Hospitality', 'is_active' => true,
        ])->assertSessionHasNoErrors();

        $this->assertSame('https://example.test/storage/department-images/u.jpg', $dept->fresh()->cover_image);
        $this->assertSame('Ushers & Hospitality', $dept->fresh()->name);
    }

    public function test_a_non_image_is_rejected(): void
    {
        $dept = $this->department('Evangelism');
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, '<?php echo "x";');

        $this->actingAs($this->admin())->post("/dashboard/departments/{$dept->id}", [
            '_method'     => 'put',
            'name'        => 'Evangelism',
            'is_active'   => true,
            'cover_image' => new UploadedFile($path, 'photo.jpg', null, null, true),
        ])->assertSessionHasErrors('cover_image');

        $this->assertNull($dept->fresh()->cover_image);
    }
}
