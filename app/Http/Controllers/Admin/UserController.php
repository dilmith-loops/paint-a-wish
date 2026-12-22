<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::orderBy('name')->get();
        $lastActive = $this->lastActive();

        return view('admin.users.index', ['users' => $users, 'lastActive' => $lastActive, 'me' => $request->user()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(null) + $this->passwordRules($request, required: true), [], $this->names());
        [$password, $generated] = $this->pickPassword($request, $data);

        $user = User::create(['name' => $data['name'], 'email' => Str::lower($data['email']), 'password' => $password]);

        return redirect()->route('admin.users.index')
            ->with('status', $user->name.' can now log in to the admin.')
            ->with('new_password', $generated ? ['who' => $user->email, 'password' => $password] : null);
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $self = $request->user()->is($user);
        $changing = $request->input('password_mode', 'keep') !== 'keep';
        $rules = $this->rules($user);
        if ($changing) {
            $rules += $this->passwordRules($request, required: true);
            if ($self) {
                $rules['current_password'] = ['required', 'current_password'];
            }
        }
        $data = $request->validate($rules, [], $this->names());

        $user->name = $data['name'];
        $user->email = Str::lower($data['email']);
        $generated = false;
        if ($changing) {
            [$password, $generated] = $this->pickPassword($request, $data);
            $user->password = $password;
            $user->remember_token = Str::random(60);
        }
        $user->save();

        if ($changing) {
            // Sign the account out everywhere else; keep this browser signed in when it is your own account.
            $this->endSessions($user, $self ? $request->session()->getId() : null);
            if ($self) {
                $request->session()->regenerate();
            }
        }

        $status = $changing
            ? ($self ? 'Your password is changed. Other devices are signed out.' : 'Password reset for '.$user->name.'. They have been signed out everywhere.')
            : 'Saved '.$user->name.'.';

        return redirect()->route('admin.users.index')
            ->with('status', $status)
            ->with('new_password', $generated ? ['who' => $user->email, 'password' => $password] : null);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors(['user' => 'You can\'t remove your own account. Ask another admin to do it.']);
        }
        if (User::count() <= 1) {
            return back()->withErrors(['user' => 'The last admin can\'t be removed.']);
        }

        $this->endSessions($user);
        $user->delete();

        return redirect()->route('admin.users.index')->with('status', $user->name.' was removed and can no longer log in.');
    }

    private function rules(?User $user): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
        ];
    }

    private function passwordRules(Request $request, bool $required): array
    {
        if ($request->input('password_mode') === 'generate') {
            return ['password_mode' => ['required', 'in:generate,type']];
        }

        return [
            'password_mode' => ['required', 'in:generate,type'],
            'password' => [$required ? 'required' : 'nullable', 'confirmed', Password::min(12)->letters()->numbers()],
        ];
    }

    /** @return array{0:string,1:bool} the password and whether it was generated */
    private function pickPassword(Request $request, array $data): array
    {
        if ($request->input('password_mode') === 'generate') {
            return [Str::password(20, symbols: false), true];
        }

        return [$data['password'], false];
    }

    private function names(): array
    {
        return ['password' => 'new password', 'current_password' => 'your current password'];
    }

    private function endSessions(User $user, ?string $keep = null): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)
                ->when($keep, fn ($q) => $q->where('id', '!=', $keep))->delete();
        }
    }

    /** @return array<int,int> user id => last activity timestamp */
    private function lastActive(): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }

        return DB::table(config('session.table', 'sessions'))->whereNotNull('user_id')
            ->groupBy('user_id')->selectRaw('user_id, max(last_activity) as t')->pluck('t', 'user_id')->all();
    }
}
