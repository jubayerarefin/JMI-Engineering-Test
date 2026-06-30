<?php

namespace App\Exports;

use App\Models\Reading;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReadingExport
{
	protected Builder $query;

	public function __construct(Builder $query)
	{
		$this->query = $query;
	}

	public function toJson(): Collection
	{
		return $this->query->with(['anemometer', 'tags'])->get()->map(function (Reading $reading) {
			return [
				'id' => $reading->id,
				'speed' => $reading->speed,
				'recorded_at' => optional($reading->recorded_at)->toJSON(),
				'anemometer_id' => $reading->anemometer_id,
				'anemometer_name' => $reading->anemometer?->name,
				'tags' => $reading->tags->pluck('name')->values()->all(),
			];
		});
	}

	public function toCsv(): StreamedResponse
	{
		$headers = [
			'Content-Type' => 'text/csv; charset=UTF-8',
			'Content-Disposition' => 'attachment; filename="readings_export.csv"',
		];

		$callback = function () {
			$file = fopen('php://output', 'w');
			fputcsv($file, ['id', 'speed', 'recorded_at', 'anemometer_id', 'anemometer_name', 'tags']);

			$this->query->with(['anemometer', 'tags'])->chunk(1000, function (Collection $readings) use ($file) {
				foreach ($readings as $reading) {
					fputcsv($file, [
						$reading->id,
						$reading->speed,
						optional($reading->recorded_at)->toJSON(),
						$reading->anemometer_id,
						$reading->anemometer?->name,
						implode(', ', $reading->tags->pluck('name')->values()->all()),
					]);
				}
			});

			fclose($file);
		};

		return response()->stream($callback, 200, $headers);
	}
}
