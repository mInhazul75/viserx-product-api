<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Requests\User\IndexUserRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Services\UserService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController
{
    public function __construct(private readonly UserService $userService)
    {
    }

    public function index(IndexUserRequest $request): View|RedirectResponse
    {
        $users = $this->userService->paginate($request->search());

        if ($users->isEmpty() && $users->currentPage() > 1) {
            return redirect()->to($users->url($users->lastPage()));
        }

        return view('admin.users.index', [
            'users' => $users,
            'search' => $request->search(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => null]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->userService->create($request->toDto());

        return redirect()->route('admin.users.index')->with('success', 'User created successfully');
    }

    public function edit(int $id): View
    {
        return view('admin.users.form', ['user' => $this->userService->find($id)]);
    }

    public function update(UpdateUserRequest $request, int $id): RedirectResponse
    {
        $this->userService->update($id, $request->toDto());

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        if ($id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $this->userService->delete($id);

        return back()->with('success', 'User deleted successfully');
    }
}
