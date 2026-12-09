<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\User;

Artisan::command('cargo:account {email} {role} {--name=CargoTrace Staff} {--reset}', function () {
    $password = $this->secret('Password (at least 12 characters)');
    $confirmation = $this->secret('Confirm password');
    $data = ['email' => $this->argument('email'), 'role' => $this->argument('role'),
        'name' => $this->option('name'), 'password' => $password, 'password_confirmation' => $confirmation];
    $validator = Validator::make($data, [
        'email' => 'required|email|max:255', 'role' => 'required|in:admin,operator,customer',
        'name' => 'required|string|max:255', 'password' => 'required|string|min:12|confirmed',
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());
        return 1;
    }

    return DB::transaction(function () use ($data, $password) {
        $user = User::where('email', $data['email'])->lockForUpdate()->first();
        if ($user && (!$this->option('reset') || $user->role !== $data['role'])) {
            $this->error('Existing account. Use --reset with its current role to rotate the password.');
            return 1;
        }

        if ($user) {
            $user->update(['password' => Hash::make($password)]);
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        } else {
            User::create(['email' => $data['email'], 'role' => $data['role'],
                'name' => $data['name'], 'password' => Hash::make($password)]);
        }
        $this->info('Account credentials saved.');
        return 0;
    });
})->purpose('Provision or reset a CargoTrace account without passing its password on the command line');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
