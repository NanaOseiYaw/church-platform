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
 * Public ministries are the five ministries of The Church of Pentecost, fixed in
 * App\Support\Ministries (owner's decision): they are not Departments, and each
 * has a page of its own. Departments keep their cover-image upload in the
 * dashboard (tested below), but no longer feed the public ministries.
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

    public function test_the_index_lists_the_five_cop_ministries_not_departments(): void
    {
        $this->department('Ushering Team');

        $this->get('/ministries')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Public/Ministries')
            ->has('ministries', 5)
            ->where('ministries.0.slug', 'men')
            ->where('ministries.0.shortName', 'PEMEM')
            ->where('ministries.0.href', '/ministries/men')
            ->where('ministries.2.slug', 'youth')
            // Youth keeps its own, richer page.
            ->where('ministries.2.href', '/ministries/youth')
            ->where('ministries.4.slug', 'evangelism'));
    }

    public function test_each_ministry_has_its_own_page(): void
    {
        foreach (['men', 'women', 'children', 'evangelism'] as $slug) {
            $this->get("/ministries/{$slug}")->assertOk()->assertInertia(fn ($page) => $page
                ->component('Public/MinistryShow')
                ->where('ministry.slug', $slug)
                ->has('others', 4)
                // Local details stay empty until the church supplies them.
                ->where('ministry.leader', null)
                ->where('ministry.meets', null));
        }

        $this->get('/ministries/youth')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Public/Youth'));
        $this->get('/ministries/ushering-team')->assertNotFound();
    }

    public function test_the_homepage_links_each_ministry_to_its_page(): void
    {
        $this->department('Ushering Team');

        $highlights = $this->get('/')->viewData('page')['props']['ministryHighlights'];

        $this->assertCount(5, $highlights);
        $this->assertSame("Men's Ministry", $highlights[0]['name']);
        $this->assertSame('/ministries/men', $highlights[0]['href']);
        $this->assertNotSame('', $highlights[0]['description']);
        $this->assertNotContains('Ushering Team', array_column($highlights, 'name'));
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
