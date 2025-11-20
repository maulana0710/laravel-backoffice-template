<?php

namespace App\Http\Controllers;

use App\Enum\HttpResponse;
use App\Http\Repositories\BaseRepository;
use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Services\UploadFileService;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class UserController extends Controller
{
    protected $baseRepository;

    public function __construct(User $user)
    {
        $this->baseRepository = new BaseRepository($user);
    }

    public function index(Request $request)
    {
        $today = date("Y-m-d");

        $data = User::select(
            'id',
            'uuid',
            'name',
            'phone',
            'address',
            'email',
            'dob',
            'gender',
            'image',
            'branch',
            'fl_active',
        )
            ->with([
                'roles:id,name',
                'branch:id,name',
            ])
            ->when($request->fl_active, function ($query) use ($request) {
                $query->where('fl_active', $request->fl_active);
            })
            ->when($request->role, function ($query) use ($request) {
                $query->whereRelation('Roles', 'id', $request->role);
            })
            ->when($request->branch, function ($query) use ($request) {
                $query->whereRelation('branch', 'id', $request->branch);
            })
            ->paginate($request->per_page ?? 10);

        $data->getCollection()->transform(function ($user) {
            $user->role = $user->roles->first() ?? null;
            unset($user->roles);
            return $user;
        });

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($data)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Data Pengguna Berhasil Didapatkan")
            ->build();
    }

    public function store(Request $request)
    {
        try {
            $requestData = $request->validate([
                'name' => 'required|string|max:255',
                'phone' => 'required|string|max:255|unique:users,phone',
                'email' => 'required|email|max:255|unique:users,email',
                'role' => 'required|exists:roles,id',
                'dob' => 'required|date',
                'gender' => 'required|in:L,P',
                'fl_active' => 'required|in:1,0',
                'address' => 'nullable|string',
                'image' => 'nullable|file|mimes:jpg,png,jpeg',
                'branch' => 'required|exists:branches,id',
                'province' => 'nullable|exists:provinces,id',
                'city' => 'nullable|exists:cities,id',
                'district' => 'nullable|exists:districts,id',
                'village' => 'nullable|exists:villages,id',
                'postcode' => 'nullable|integer',
            ]);

            if ($request->hasFile('image')) {
                $fileName  = UploadFileService::upload($request->image, 'user');
                $requestData['image'] = $fileName;
            }

            $role = Role::where('guard_name', 'api')->where('id', $request->role)->first();

            $branch = Branch::select('id')->where('id', $request->branch)->first();
            $requestData['branch'] = $branch->id;
            $requestData['password'] = bcrypt($request->password);

            $user = User::create($requestData);
            $user->assignRole($role->name);

            return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
                ->withData($user)
                ->withHttpCode(HttpResponse::HTTP_CREATED)
                ->withMessage("User created successfully")
                ->build();

        } catch (\Exception $e) {
            return ResponseBuilder::asError(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
                ->withMessage("An error occurred while creating the user.")
                ->withHttpCode(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
                ->withData(['error' => $e->getMessage()])
                ->build();
        }
    }


    public function show($uuid)
    {
        $user = User::with([
            'roles:id,name',
            'branch:id,name',
        ])
            ->where('uuid', $uuid)
            ->first();

        if (!$user) {
            abort(404, 'User not found');
        }

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($user)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("User retrieved successfully")
            ->build();
    }

    public function update(Request $request, $uuid)
    {
        $user = User::with(
            'roles:id,name',
            'branch:id,uuid,name'
        )->where('uuid', $uuid)->firstOrFail();

        $requestData = $request->validate([
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255|unique:users,phone,' . $user->id,
            'email' => 'nullable|email|max:255|unique:users,email,' . $user->id,
            'dob' => 'nullable|date',
            'gender' => 'nullable|in:L,P',
            'fl_active' => 'nullable|in:1,0',
            'image' => 'nullable|file|mimes:jpg,png,jpeg',
            'branch' => 'nullable|exists:branches,uuid',
            'role' => 'nullable|exists:roles,id',
            'province' => 'nullable|exists:provinces,id',
            'city' => 'nullable|exists:cities,id',
            'district' => 'nullable|exists:districts,id',
            'village' => 'nullable|exists:villages,id',
            'postcode' => 'nullable|integer',
            'address' => 'nullable|string',
        ]);

        if ($request->hasFile('image')) {
            $fileName  = UploadFileService::upload($request->image, 'user');
            $requestData['image'] = $fileName;
        }

        $branch = Branch::select('id')->where('id', $request->branch)->first();
        $requestData['branch'] = $branch->id ?? 1;

        $user->update($requestData);

        $role = Role::where('id', $request->role)->first();

        if ($role) {
            $user->roles()->detach();
            $user->roles()->attach($role->id);
        }

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($user)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("User updated successfully")
            ->build();
    }



    public function destroy($uuid)
    {
        $user = User::where('uuid', $uuid)->first();

        if (!$user) {
            abort(404, 'User not found');
        }

        $user->delete();

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withMessage("User deleted successfully")
            ->build();
    }
}
