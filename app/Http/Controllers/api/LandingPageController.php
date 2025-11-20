<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\VisitTracker;
use Exception;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class LandingPageController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index()
  {
    //
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(Request $request)
  {
    //
  }

  /**
   * Display the specified resource.
   */
  public function show(string $id)
  {
    //
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, string $id)
  {
    //
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(string $id)
  {
    //
  }

  public function fcapi(Request $request)
  {

    if ($request->isMethod('get')) {
      return ResponseBuilder::asSuccess()
        ->withHttpCode(200)
        ->withMessage('FCAPI endpoint accessed via GET.')
        ->build();
    }


    try {
      $response = VisitTracker::create([
        'ip_address' => $request->ip(),
        'user_agent' => $request->header('user-agent'),
        'url' => $request->href,
        'event_id' => $request->eventID,
        'platform' => $request->platform,
        'category' => $request->category,
        'content_name' => $request->content_name,
        'content_category' => $request->content_category,
        'utm_source' => $request->utm_source,
        'chat_id' => $request->chat_id,
        'event' => 'Lead',
        'clid' => $request->clid,
        'fbc' => $request->fbc,
        'fbc1' => $request->customfbc,
        'fbp' => $request->fbp,
        // 'type' => 'Lead'
      ]);

      return ResponseBuilder::asSuccess()
        ->withHttpCode(200)
        ->withMessage('FCAPI tracking created successfully.')
        ->withData($response)
        ->build();
        
    } catch (Exception $e) {
      return response()->json([
        'status' => 500,
        'message' => $e->getMessage(),
      ]);
    }
  }
}
