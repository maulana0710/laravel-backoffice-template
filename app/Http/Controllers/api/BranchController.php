<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Ramsey\Uuid\Uuid;

class BranchController extends Controller
{
    public function index()
    {
        try {
            $branches = Branch::all();
            return ResponseBuilder::asSuccess()
                ->withData($branches)
                ->build();
        } catch (\Throwable $th) {
            return ResponseBuilder::asError(500)
                ->withMessage($th)
                ->build();
        }
    }

    public function show($id)
    {
        try {
            $branch = Branch::where('uuid', $id)->first();

            if (!$branch) {
                return ResponseBuilder::asError(404)
                    ->withMessage('Branch not found')
                    ->build();
            }

            return ResponseBuilder::asSuccess()
                ->withData($branch)
                ->build();
        } catch (\Throwable $th) {
            return ResponseBuilder::asError(500)
                ->withMessage($th)
                ->build();
        }
    }


    public function store(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'address' => 'nullable|string|max:255',
                'province' => 'nullable|string|max:255',
                'city' => 'nullable|string|max:255',
                'district' => 'nullable|string|max:255',
                'village' => 'nullable|string|max:255',
                'fl_active' => 'required|boolean',
            ]);

            $branch = Branch::create([
                'uuid' => Uuid::uuid4()->toString(),
                'name' => $request->name,
                'address' => $request->address,
                'province' => $request->province,
                'city' => $request->city,
                'district' => $request->district,
                'village' => $request->village,
                'fl_active' => $request->fl_active,
                'created_at' => now(),
            ]);

            return ResponseBuilder::asSuccess()
                ->withMessage('Branch created successfully')
                ->withData($branch)
                ->build();
        } catch (\Throwable $th) {
            return ResponseBuilder::asError(500)
                ->withMessage($th->getMessage())
                ->build();
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'address' => 'nullable|string|max:255',
                'province' => 'nullable|string|max:255',
                'city' => 'nullable|string|max:255',
                'district' => 'nullable|string|max:255',
                'village' => 'nullable|string|max:255',
                'fl_active' => 'required|boolean',
            ]);

            $branch = Branch::where('uuid', $id)->first();

            if (!$branch) {
                return ResponseBuilder::asError(404)
                    ->withMessage('Branch not found')
                    ->build();
            }

            $branch->update([
                'name' => $request->name,
                'address' => $request->address,
                'province' => $request->province,
                'city' => $request->city,
                'district' => $request->district,
                'village' => $request->village,
                'fl_active' => $request->fl_active,
                'updated_at' => now(),
            ]);

            return ResponseBuilder::asSuccess()
                ->withMessage('Branch updated successfully')
                ->withData($branch)
                ->build();
        } catch (\Throwable $th) {
            return ResponseBuilder::asError(500)
                ->withMessage($th)
                ->build();
        }
    }

    public function delete($id)
    {
        try {
            $branch = Branch::where('uuid', $id)->first();

            if (!$branch) {
                return ResponseBuilder::asError(404)
                    ->withMessage('Branch not found')
                    ->build();
            }

            $branch->delete();

            return ResponseBuilder::asSuccess()
                ->withMessage('Branch deleted successfully')
                ->build();
        } catch (\Throwable $th) {
            return ResponseBuilder::asError(500)
                ->withMessage($th)
                ->build();
        }
    }
}
