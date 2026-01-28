<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ProductImportService;

class ImportProductsCommand extends Command
{
    protected $signature = 'products:import';
    protected $description = 'Import products from CSV files';

    public function handle(ProductImportService $service): int
    {
        $this->info('Starting product import...');
        
        $service->run();

        $this->info('Product import finished.');

        return Command::SUCCESS;
    }
}