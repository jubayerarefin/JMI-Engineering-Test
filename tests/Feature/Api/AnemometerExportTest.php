<?php

namespace Tests\Feature\Api;

use App\Models\Anemometer;
use Tests\TestCase;

class AnemometerExportTest extends TestCase
{
	public function test_unauthenticated_user_cannot_export_anemometers(): void
	{
		$response = $this->getJson('/api/anemometers/export?format=json');
		$response->assertStatus(401);
	}

	public function test_can_export_anemometers_as_json(): void
	{
		$this->actingAsUser();
		Anemometer::factory()->create(['name' => 'Station Alpha', 'longitude' => 1.23, 'latitude' => 4.56]);

		$response = $this->getJson('/api/anemometers/export?format=json');

		$response->assertOk();
		$response->assertHeader('Content-Type', 'application/json');

		$data = $response->json();
		$this->assertCount(1, $data);
		$this->assertEquals('Station Alpha', $data[0]['name']);
		$this->assertEquals(1.23, $data[0]['longitude']);
	}

	public function test_can_export_anemometers_as_csv(): void
	{
		$this->actingAsUser();
		Anemometer::factory()->create(['name' => 'Station Beta', 'longitude' => 7.89, 'latitude' => 0.12]);

		$response = $this->get('/api/anemometers/export?format=csv');

		$response->assertOk();
		$response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

		$content = $response->streamedContent();
		$lines = explode("\n", trim($content));

		$this->assertGreaterThanOrEqual(2, count($lines));
		$this->assertStringContainsString('id,name,longitude,latitude', $lines[0]);
		$this->assertStringContainsString('Station Beta', $lines[1]);
		$this->assertStringContainsString('7.89', $lines[1]);
	}
}
