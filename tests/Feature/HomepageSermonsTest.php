<?php

namespace Tests\Feature;

use App\Models\Church;
use App\Models\Sermon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The homepage shows its first sermon large as the proof of the preaching.
 * On the live site a 34-second YouTube Short took that slot because it was the
 * newest upload, labelled "0 min 34 sec". The lead is now the newest
 * full-length sermon; clips stay in the list beside it.
 */
class HomepageSermonsTest extends TestCase
{
    use RefreshDatabase;

    private Church $church;

    protected function setUp(): void
    {
        parent::setUp();
        $this->church = Church::create(['name' => 'COP Amsterdam', 'is_active' => true]);
        app()->instance('church', $this->church);
        app()->instance('church.id', $this->church->id);
    }

    private function sermon(string $title, int $daysAgo, ?int $seconds): Sermon
    {
        return Sermon::create([
            'church_id'        => $this->church->id,
            'title'            => $title,
            'slug'             => str($title)->slug(),
            'visibility'       => 'public',
            'preached_at'      => now()->subDays($daysAgo),
            'duration_seconds' => $seconds,
        ]);
    }

    private function homepageTitles(): array
    {
        return array_column($this->get('/')->viewData('page')['props']['latestSermons'], 'title');
    }

    public function test_a_newer_short_does_not_lead(): void
    {
        $this->sermon('Sunday Service', 7, 2 * 3600);
        $this->sermon('Short Clip', 1, 34);
        $this->sermon('Older Service', 14, 90 * 60);

        $this->assertSame(['Sunday Service', 'Short Clip', 'Older Service'], $this->homepageTitles());
    }

    public function test_newest_first_when_it_is_full_length(): void
    {
        $this->sermon('Newest Service', 1, 2 * 3600);
        $this->sermon('Clip', 3, 40);
        $this->sermon('Older Service', 7, 3600);

        $this->assertSame(['Newest Service', 'Clip', 'Older Service'], $this->homepageTitles());
    }

    public function test_unknown_length_counts_as_full_length(): void
    {
        $this->sermon('Uploaded Without Length', 1, null);
        $this->sermon('Earlier Service', 7, 3600);

        $this->assertSame('Uploaded Without Length', $this->homepageTitles()[0]);
    }

    public function test_only_clips_falls_back_to_newest_first(): void
    {
        $this->sermon('Clip A', 1, 30);
        $this->sermon('Clip B', 2, 45);

        $this->assertSame(['Clip A', 'Clip B'], $this->homepageTitles());
    }

    public function test_durations_read_naturally(): void
    {
        $cases = [34 => '34 sec', 60 => '1 min', 42 * 60 + 30 => '42 min', 3600 => '1 h', 102 * 60 => '1 h 42 min'];

        foreach ($cases as $seconds => $expected) {
            $this->assertSame($expected, (new Sermon(['duration_seconds' => $seconds]))->duration);
        }
        $this->assertNull((new Sermon(['duration_seconds' => null]))->duration);
    }
}
