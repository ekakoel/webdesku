<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $users) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $roleOptions = collect(config('permissions.roles'))
            ->only([...array_keys(User::assignableRolesFor($actor)), User::ROLE_PUBLIC])
            ->all();

        $role = $request->string('role')->toString();
        $search = trim($request->string('q')->toString());

        $items = User::query()
            ->visibleTo($actor)
            ->when(array_key_exists($role, $roleOptions), fn ($query) => $query->where('role', $role))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('items', 'roleOptions', 'role', 'search'));
    }

    public function create(Request $request): View
    {
        return view('admin.users.create', [
            'item' => new User(['role' => User::ROLE_APARAT, 'is_active' => true]),
            'roleOptions' => User::assignableRolesFor($request->user()),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->users->create($request->validated());

        return redirect()->route('admin.users.index')->with('status', 'User berhasil ditambahkan.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->ensureVisible($request->user(), $user);

        $roleOptions = User::assignableRolesFor($request->user());
        if (! array_key_exists($user->role, $roleOptions)) {
            $roleOptions = [$user->role => $user->roleLabel()] + $roleOptions;
        }

        return view('admin.users.edit', [
            'item' => $user,
            'roleOptions' => $roleOptions,
            'isSelf' => $request->user()->is($user),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->users->update($request->user(), $user, [
            ...$request->safe()->only(['name', 'email', 'role', 'password']),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.users.index')->with('status', 'User berhasil diperbarui.');
    }

    /**
     * Super admin (developer) tidak terlihat oleh role lain.
     */
    private function ensureVisible(User $actor, User $target): void
    {
        abort_unless(User::query()->visibleTo($actor)->whereKey($target->getKey())->exists(), 404);
    }
}
