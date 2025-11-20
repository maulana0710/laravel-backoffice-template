<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\OrderDeliveryHead;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DailyProductionCodeGenerator extends Command
{
  /**
   * The name and signature of the console command.
   *
   * @var string
   */
  protected $signature = 'orders:generate-production-code';

  /**
   * The console command description.
   *
   * @var string
   */
  protected $description = '';

  /**
   * Execute the console command.
   */
  public function handle()
  {
    Log::channel('order')->info("Create production code: " . date('Y-m-d H:i:s'));

    try {
      DB::beginTransaction();

      $branch = Branch::first();
      if (!$branch) {
        Log::channel('order')->error("Branch not found");
        return 1;
      }

      $deliveryDate = now()->format('Y-m-d');

      $code = OrderDeliveryHead::where('branch_id', $branch->id)
        ->where('delivery_date', $deliveryDate)
        ->first();

      if ($code) {
        Log::channel('order')->info("Production code already exists");
        return 0;
      }

      $production_code = 'FB' . $branch->id . date('Ymdhis');

      $deliveryHead = OrderDeliveryHead::create([
        'branch_id' => $branch->id,
        'delivery_date' => $deliveryDate,
        'production_code' => $production_code
      ]);

      DB::commit();

      Log::channel('order')->info("Production code {$production_code} created successfully.");

      return 0;
    } catch (\Throwable $th) {
      DB::rollBack();
      Log::channel('order')->error("An error has occurred: {$th->getMessage()}");
      return 1;
    }
  }
}
