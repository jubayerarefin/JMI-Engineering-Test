<?php

namespace App\Exports;

use App\Models\Anemometer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnemometerExport
{
	protected Builder $query;

	public function __construct(Builder $query)
	{
		$this->query = $query;
	}

	public function toJson(): Collection
	{
		return $this->query->get()->map(function (Anemometer $anemometer) {
			return [
				'id' => $anemometer->id,
				'name' => $anemometer->name,
				'longitude' => $anemometer->longitude,
				'latitude' => $anemometer->latitude,
			];
		});
	}

	public function toCsv(): StreamedResponse
	{
		$headers = [
			'Content-Type' => 'text/csv; charset=UTF-8',
			'Content-Disposition' => 'attachment; filename="anemometers_export.csv"',
		];

		$callback = function () {
			$file = fopen('php://output', 'w');
			fputcsv($file, ['id', 'name', 'longitude', 'latitude']);

			$this->query->chunk(1000, function (Collection $anemometers) use ($file) {
				foreach ($anemometers as $anemometer) {
					fputcsv($file, [
						$anemometer->id,
						$anemometer->name,
						$anemometer->longitude,
						$anemometer->latitude,
					]);
				}
			});

			fclose($file);
		};

		return response()->stream($callback, 200, $headers);
	}
}
