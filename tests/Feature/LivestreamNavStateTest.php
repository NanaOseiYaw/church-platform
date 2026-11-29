<?php

namespace Tests\Feature;

use App\Models\Church;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every page shares the livestream state the navbar needs: whether a stream is
 * set up at all (otherwise "Live" is hidden) and whether an admin has marked it
 * live right now (only then does the red dot pulse). A permanently pulsing dot
 * told visitors the church was on air when it was not.
 */
class LivestreamNavStateTest extends TestCase
{
    use RefreshDatabase;

    private function churchWith(array $livestream): void
    {
        $church = Church::create([
            'name'      => 'COP Amsterdam',
            'is_active' => true,
            'settings'  => ['livestream' => $livestream],
        ]);
        app()->instance('church', $church);
        app()->instance('church.id', $church->id);
    }

    private function shared(): array
    {
        return $this->get('/')->viewData('page')['props']['livestream'];
    }

    public function test_no_stream_configured_hides_live(): void
    {
        $this->churchWith([]);

        $this->assertSame(['enabled' => false, 'live' => false], $this->shared());
    }

    public function test_configured_stream_that_is_not_on_air(): void
    {
        $this->churchWith(['embed_url' => 'https://www.youtube.com/embed/live_stream?channel=x']);

        $this->assertSame(['enabled' => true, 'live' => false], $this->shared());
    }

    public function test_configured_stream_marked_live(): void
    {
        $this->churchWith(['stream_url' => 'https://youtube.com/@church/live', 'auto_live' => true]);

        $this->assertSame(['enabled' => true, 'live' => true], $this->shared());
    }

    public function test_live_flag_without_a_stream_is_not_live(): void
    {
        $this->churchWith(['auto_live' => true]);

        $this->assertSame(['enabled' => false, 'live' => false], $this->shared());
    }
}
