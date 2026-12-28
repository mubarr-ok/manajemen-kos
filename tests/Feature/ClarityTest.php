<?php

namespace Tests\Feature;

use App\Models\ImportBatch;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClarityTest extends TestCase
{
    use RefreshDatabase;

    public function test_clarity_loads_once_in_the_head_of_each_page(): void
    {
        $this->withoutVite();
        config(['services.clarity.project_id' => 'testid123']);
        $this->assertClarityOnce('/');
        $this->assertClarityOnce('/masuk');

        $owner = User::create([
            'name' => 'Pemilik', 'email' => 'owner@example.test', 'password' => 'test-password',
        ]);
        $this->actingAs($owner);
        $room = Room::create(['name' => 'Kamar 01', 'price' => 850000]);
        $batch = ImportBatch::create([
            'user_id' => $owner->id, 'code' => 'IMP-TEST', 'filename' => 'uji.csv', 'status' => 'review',
        ]);

        foreach ([
            '/dashboard', '/kamar', "/kamar/{$room->id}", '/penghuni', '/pembayaran',
            '/simulasi', '/simulasi/data', '/impor', "/impor/{$batch->id}",
        ] as $uri) {
            $this->assertClarityOnce($uri);
        }
    }

    public function test_clarity_is_omitted_without_a_project_id(): void
    {
        $this->withoutVite();
        config(['services.clarity.project_id' => null]);
        $this->get('/')->assertOk()->assertDontSee('clarity.ms/tag/');
    }

    private function assertClarityOnce(string $uri): void
    {
        $html = $this->get($uri)->assertOk()->getContent();
        $head = explode('</head>', $html, 2)[0];
        $this->assertSame(1, substr_count($html, 'https://www.clarity.ms/tag/'), $uri);
        $this->assertStringContainsString('https://www.clarity.ms/tag/', $head, $uri);
        $this->assertStringContainsString('"testid123"', $head, $uri);
    }
}
