<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class DashboardRevenueController extends Controller {
  public function grafikTeam(Request $request) {
    $today = now();
    $oneWeekAgo = now()->subDays(7)->startOfDay();

    $data = Order::join('users as sales', 'sales.id', '=', 'orders.created_by')
      ->selectRaw('
        DATE(orders.created_at) as date,
        SUM(orders.total_bill) as total,
        sales.name as sales_name
      ')
      ->whereBetween('orders.created_at', [$oneWeekAgo, $today])
      ->where('orders.status', 'success')
      ->groupBy('date', 'sales.name')
      ->get();

    $sales = $data->pluck('sales_name')->unique()->values();

    return response()->json([
      'data' => $data,
      'sales' => $sales
    ]);
  }

  public function grafikRevenue(Request $request) {
    $today = now();
    $oneWeekAgo = now()->subDays(7)->startOfDay();

    $data = Order::selectRaw('
      DATE(orders.created_at) as date,
      SUM(orders.total_bill) as revenue
    ')
      ->whereBetween('orders.created_at', [$oneWeekAgo, $today])
      ->where('orders.status', 'success')
      ->groupBy('date')
      ->get();

    return response()->json([
      'data' => $data
    ]);
  }
}
