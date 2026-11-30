<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InitialAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $owner = $this->accountDetails('initial_owner', 'LOOMFLOW_OWNER');
        $operator = $this->accountDetails('initial_operator', 'LOOMFLOW_OPERATOR');

        if (mb_strtolower($owner['email']) === mb_strtolower($operator['email'])) {
            throw new RuntimeException('LOOMFLOW_OWNER_EMAIL and LOOMFLOW_OPERATOR_EMAIL must be different.');
        }

        DB::transaction(function () use ($owner, $operator): void {
            $this->ensureAccount($owner, 'owner', ['admin', 'owner']);
            $this->ensureAccount($operator, 'operator', ['operator']);
        });

        $this->command?->info('Owner and operator accounts are ready.');
    }

    /**
     * @return array{name: string, email: string, password: string}
     */
    private function accountDetails(string $configKey, string $environmentPrefix): array
    {
        $configuredAccount = config("app.{$configKey}", []);
        $account = [
            'name' => trim((string) ($configuredAccount['name'] ?? '')),
            'email' => trim((string) ($configuredAccount['email'] ?? '')),
            'password' => (string) ($configuredAccount['password'] ?? ''),
        ];

        if (
            $account['name'] === ''
            || filter_var($account['email'], FILTER_VALIDATE_EMAIL) === false
            || strlen($account['password']) < 12
        ) {
            throw new RuntimeException("Set {$environmentPrefix}_NAME, {$environmentPrefix}_EMAIL, and a password of at least 12 characters in .env.");
        }

        return $account;
    }

    /**
     * @param  array{name: string, email: string, password: string}  $account
     * @param  list<string>  $allowedExistingRoles
     */
    private function ensureAccount(array $account, string $role, array $allowedExistingRoles): void
    {
        $user = User::query()->where('email', $account['email'])->first();

        if ($user !== null) {
            if ($user->role !== $role && ! in_array($user->role, $allowedExistingRoles, true)) {
                throw new RuntimeException("The configured {$role} email {$account['email']} already belongs to a {$user->role} account.");
            }

            $user->forceFill([
                'name' => $account['name'],
                'password' => $account['password'],
                'role' => $role,
            ])->save();

            return;
        }

        $user = User::create([
            'name' => $account['name'],
            'email' => $account['email'],
            'password' => $account['password'],
        ]);
        $user->forceFill(['role' => $role])->save();
    }
}
