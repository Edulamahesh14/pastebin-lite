<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\Import;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class ProcessUserChunk implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public array $records;
    public int $importId;

    public function __construct(array $records, int $importId)
    {
        $this->records  = $records;
        $this->importId = $importId;
    }

    public function handle(): void
    {
        $import = Import::find($this->importId);
        if (! $import) {
            Log::error("Import #{$this->importId} not found while processing chunk.");
            return;
        }

        $success = 0;
        $failed  = 0;
        $errors  = [];

        foreach ($this->records as $rowIndex => $record) {

            $name  = $record['name']  ?? null;
            $email = $record['email'] ?? null;

            // Validate email
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $failed++;
                $errors[] = "Invalid email at chunk row {$rowIndex}: " . json_encode($record);
                continue;
            }

            try {
                User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name'     => $name,
                        'password' => Hash::make('password')
                    ]
                );

                $success++;

            } catch (\Exception $e) {
                $failed++;
                $errors[] = "Row {$rowIndex}: " . $e->getMessage();
            }
        }

        // Atomic increments
        $import->increment('success_count', $success);
        $import->increment('failed_count', $failed);

        // Merge existing + new errors
        $existing = $import->errors ?? [];
        $import->update([
            'errors' => array_merge($existing, $errors),
        ]);
    }
}
