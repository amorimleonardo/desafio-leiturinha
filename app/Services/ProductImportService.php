<?php

namespace App\Services;

use App\Repositories\ImportFileRepository;
use App\Models\Product;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProductImportService
{
    private const IMPORT_PATH = 'imports/products';

    public function __construct(
        private ImportFileRepository $importFileRepository
    ) {}

    public function run(): void
    {
        $files = Storage::disk('local')->allFiles(self::IMPORT_PATH);

        Log::info('Import files found', [
            'files' => $files
        ]);

        foreach ($files as $filePath) {
            $filename = basename($filePath);

            $importFile = $this->importFileRepository->lockFile($filename);

            if (! $importFile) {
                continue;
            }

            try {
                $this->processFile($filePath);
                $this->importFileRepository->markAsProcessed($importFile);
            } catch (\Throwable $e) {
                Log::error('Error processing file', [
                    'file' => $filename,
                    'error' => $e->getMessage(),
                ]);

                $this->importFileRepository->markAsFailed($importFile, $e->getMessage());
            }
        }
    }

    private function processFile(string $filePath): void
    {
        $stream = Storage::disk('local')->readStream($filePath);

        if (! $stream) {
            throw new \RuntimeException('Unable to open file');
        }

        $header = null;

        while (($line = fgetcsv($stream, 0, ';')) !== false) {
            if (! $header) {
                $header = $line;
                continue;
            }

            $data = array_combine($header, $line);

            try {
                $this->processLine($data);
            } catch (\Throwable $e) {
                Log::warning('Error processing line', [
                    'file' => $filePath,
                    'line' => $data,
                    'error' => $e->getMessage(),
                ]);

                continue;
            }
        }

        fclose($stream);
    }

    private function processLine(array $data): void
    {
        $this->validateLine($data);

        Product::updateOrCreate(
            ['external_id' => $data['external_id']],
            [
                'name' => $data['name'],
                'price' => (float) $data['price'],
                'stock' => (int) $data['stock'],
                'active' => filter_var($data['active'], FILTER_VALIDATE_BOOLEAN),
            ]
        );
    }

    private function validateLine(array $data): void
    {
        if (empty($data['external_id']) || empty($data['name'])) {
            throw new \InvalidArgumentException('Missing required fields');
        }

        if ((float) $data['price'] <= 0) {
            throw new \InvalidArgumentException('Invalid price');
        }

        if ((int) $data['stock'] < 0) {
            throw new \InvalidArgumentException('Invalid stock');
        }
    }
}