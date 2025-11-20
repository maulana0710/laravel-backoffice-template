<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Ramsey\id\id;

class RoleController extends Controller {
  public function index() {
    try {
      $roles = Role::all();
      return ResponseBuilder::asSuccess()
        ->withData($roles)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th)
        ->build();
    }
  }

  public function show($uuid) {
    try {
      $roles = Role::where('uuid', $uuid)->first();

      if (!$roles) {
        return ResponseBuilder::asError(404)
          ->withMessage('Role not found')
          ->build();
      }

      return ResponseBuilder::asSuccess()
        ->withData($roles)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th)
        ->build();
    }
  }


  public function store(Request $request) {
    try {
      $request->validate([
        'name' => 'required|string|max:255',
        'guard_name' => 'required|string|max:255',
      ]);

      $role = Role::create([
        'name' => $request->name,
        'guard_name' => $request->guard_name,
        'created_at' => now(),
      ]);

      return ResponseBuilder::asSuccess()
        ->withMessage('Branch created successfully')
        ->withData($role)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function update(Request $request, $uuid) {
    try {
      $request->validate([
        'name' => 'required|string|max:255',
        'guard_name' => 'required|string|max:255',
      ]);

      $role = Role::where('uuid', $uuid)->first();

      if (!$role) {
        return ResponseBuilder::asError(404)
          ->withMessage('Branch not found')
          ->build();
      }

      $role->update([
        'name' => $request->name,
        'guard_name' => $request->guard_name,
        'updated_at' => now(),
      ]);

      return ResponseBuilder::asSuccess()
        ->withMessage('Role updated successfully')
        ->withData($role)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th)
        ->build();
    }
  }

  public function delete($uuid) {
    try {
      $role = Role::where('uuid', $uuid)->first();

      if (!$role) {
        return ResponseBuilder::asError(404)
          ->withMessage('Role not found')
          ->build();
      }

      $role->delete();

      return ResponseBuilder::asSuccess()
        ->withMessage('Role deleted successfully')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th)
        ->build();
    }
  }
}
