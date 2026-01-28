<?php

namespace App\Repositories;

use App\Models\ImportFile;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ImportFileRepository
{
    public function lockFile(string $filename): ?ImportFile
    {
        return DB::transaction(function () use ($filename) {
            $file = ImportFile::where('filename', $filename)
                ->lockForUpdate()
                ->first();

            if ($file && $file->status === 'processed') {
                return null;
            }

            if (! $file) {
                $file = ImportFile::create([
                    'filename' => $filename,
                    'status' => 'processing',
                    'started_at' => Carbon::now(),
                ]);
            } else {
                if ($file->status === 'processing') {
                    return null;
                }

                $file->update([
                    'status' => 'processing',
                    'started_at' => Carbon::now(),
                    'error_message' => null,
                ]);
            }

            return $file;
        });
    }

    public function markAsProcessed(ImportFile $file): void
    {
        $file->update([
            'status' => 'processed',
            'finished_at' => now(),
        ]);
    }

    public function markAsFailed(ImportFile $file, string $error): void
    {
        $file->update([
            'status' => 'failed',
            'finished_at' => now(),
            'error_message' => $error,
        ]);
    }
}