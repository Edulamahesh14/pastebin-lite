<?php

namespace App\Jobs;

use App\Models\Import;
use Illuminate\Bus\Queueable;
use Illuminate\Bus\Batch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use League\Csv\Reader;
use Throwable;

class ProcessUserCsv implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $importId;
    public string $filePath;
    public int $chunkSize = 500;  // adjust as needed

    public function __construct(int $importId, string $filePath)
    {
        $this->importId = $importId;
        $this->filePath = $filePath;
    }

    public function handle(): void
    {
        $import = Import::find($this->importId);
        if (!$import) {
            Log::error("Import record not found for ID {$this->importId}");
            return;
        }

        $import->update([
            'status' => 'processing'
        ]);

        $fullPath = storage_path('app/' . $this->filePath);

        if (!file_exists($fullPath)) {
            $import->update([
                'status' => 'failed',
                'errors' => ['CSV file missing: ' . $this->filePath]
            ]);
            return;
        }

        /** Load CSV */
        $records = [];

        if (class_exists(Reader::class)) {
            $csv = Reader::createFromPath($fullPath, 'r');
            $csv->setHeaderOffset(0);

            foreach ($csv->getRecords() as $row) {
                $records[] = $row;
            }
        } else {
            // fallback
            $handle = fopen($fullPath, 'r');
            $header = fgetcsv($handle);

            while (($row = fgetcsv($handle)) !== false) {
                $records[] = array_combine($header, $row);
            }

            fclose($handle);
        }

        // Total rows (before chunking)
        $import->update(['total' => count($records)]);

        // Split CSV into chunks
        $chunks = array_chunk($records, $this->chunkSize);

        $jobs = [];

        foreach ($chunks as $chunk) {
            $jobs[] = new ProcessUserChunk($chunk, $this->importId);
        }

        /** Create Laravel Batch */
        $batch = Bus::batch($jobs)
            ->then(function (Batch $batch) use ($import) {
                $import->update([
                    'status' => 'completed'
                ]);
            })
            ->catch(function (Batch $batch, Throwable $e) use ($import) {
                $import->update([
                    'status' => 'failed',
                    'errors' => array_merge($import->errors ?? [], [$e->getMessage()])
                ]);
            })
            ->finally(function (Batch $batch) {
                Log::info("Batch {$batch->id} finished processing.");
            })
            ->dispatch();

        /** Store batch_id in import record */
        $import->update([
            'batch_id' => $batch->id
        ]);
    }

    public function failed(Throwable $e): void
    {
        $import = Import::find($this->importId);

        if ($import) {
            $import->update([
                'status' => 'failed',
                'errors' => array_merge($import->errors ?? [], [$e->getMessage()])
            ]);
        }

        Log::error("ProcessUserCsv Failed: " . $e->getMessage());
    }
}
