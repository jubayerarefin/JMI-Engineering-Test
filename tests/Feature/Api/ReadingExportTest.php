<?php

namespace Tests\Feature\Api;

use App\Models\Anemometer;
use App\Models\Reading;
use App\Models\Tag;
use Tests\TestCase;

class ReadingExportTest extends TestCase
{
	public function test_unauthenticated_user_cannot_export_readings(): void
	{
		$response = $this->getJson('/api/readings/export?format=json');
		$response->assertStatus(401);
	}

	public function test_can_export_readings_as_json(): void
	{
		$this->actingAsUser();
		$anemometer = Anemometer::factory()->create(['name' => 'Test Anemometer']);
		Reading::factory()->create([
			'anemometer_id' => $anemometer->id,
			'speed' => 10.5,
			'recorded_at' => '2025-06-21T08:00:00Z',
		]);

		$response = $this->getJson('/api/readings/export?format=json');

		$response->assertOk();
		$response->assertHeader('Content-Type', 'application/json');

		$data = $response->json();
		$this->assertCount(1, $data);
		$this->assertEquals(10.5, $data[0]['speed']);
		$this->assertNotNull($data[0]['recorded_at']);
	}

	public function test_can_export_readings_as_csv(): void
	{
		$this->actingAsUser();
		$anemometer = Anemometer::factory()->create(['name' => 'Test Anemometer']);
		$reading = Reading::factory()->create([
			'anemometer_id' => $anemometer->id,
			'speed' => 12.3,
			'recorded_at' => '2025-06-21T09:00:00Z',
		]);
		$tag = Tag::firstOrCreate(['name' => 'stormy']);
		$reading->tags()->sync([$tag->id]);

		$response = $this->get('/api/readings/export?format=csv');

		$response->assertOk();
		$response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

		$content = $response->streamedContent();
		$lines = explode("\n", trim($content));

		$this->assertGreaterThanOrEqual(2, count($lines));
		$this->assertStringContainsString('id,speed,recorded_at,anemometer_id,anemometer_name,tags', $lines[0]);
		$this->assertStringContainsString('12.3', $lines[1]);
		$this->assertStringContainsString('stormy', $lines[1]);
		$this->assertStringContainsString('Test Anemometer', $lines[1]);
	}

	public function test_can_filter_export_by_tags(): void
	{
		$this->actingAsUser();
		$tag1 = Tag::firstOrCreate(['name' => 'tag1']);
		$tag2 = Tag::firstOrCreate(['name' => 'tag2']);

		$r1 = Reading::factory()->create();
		$r1->tags()->sync([$tag1->id]);

		$r2 = Reading::factory()->create();
		$r2->tags()->sync([$tag2->id]);

		// Filter for tag1
		$response = $this->getJson('/api/readings/export?format=json&tags_any=tag1');
		$response->assertOk();
		$this->assertCount(1, $response->json());
		$this->assertEquals($r1->id, $response->json()[0]['id']);
	}

	public function test_can_filter_export_by_anemometer(): void
	{
		$this->actingAsUser();
		$a1 = Anemometer::factory()->create();
		$a2 = Anemometer::factory()->create();

		$r1 = Reading::factory()->create(['anemometer_id' => $a1->id]);
		$r2 = Reading::factory()->create(['anemometer_id' => $a2->id]);

		$response = $this->getJson("/api/readings/export?format=json&anemometer={$a1->id}");
		$response->assertOk();
		$this->assertCount(1, $response->json());
		$this->assertEquals($r1->id, $response->json()[0]['id']);
	}
}
