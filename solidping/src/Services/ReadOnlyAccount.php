<?php

namespace SolidPing\Pelican\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;

/**
 * The account whose key SolidPing gets. A key of the Client API has the rights
 * of its owner and no read-only mode, so the owner is an account that can only
 * view servers.
 *
 * Not an application key with read permissions: reading servers there includes
 * their environment variables, passwords too, reading nodes includes the token of
 * their daemon, and it does not give the live state of a server.
 */
class ReadOnlyAccount
{
    public const ROLE = 'SolidPing (read only)';

    public const PERMISSIONS = ['viewList server', 'view server'];

    /** How the account is found again, whatever its name becomes. */
    public const EXTERNAL_ID = 'solidping-plugin';

    private const NAME = 'solidping';

    public function find(): ?User
    {
        return User::query()->where('external_id', self::EXTERNAL_ID)->first();
    }

    /** Creates the account, or takes back any right it was given since. */
    public function ensure(): User
    {
        return DB::transaction(function () {
            /** @var Role $role */
            $role = Role::findOrCreate(self::ROLE, Role::DEFAULT_GUARD_NAME);
            $role->syncPermissions(array_map(
                fn (string $name) => Permission::findOrCreate($name, Role::DEFAULT_GUARD_NAME),
                self::PERMISSIONS,
            ));

            $user = $this->find() ?? $this->create();

            // The owner of a server, and the people it is shared with, can write whatever their role is.
            if ($user->servers()->exists() || $user->subServers()->exists()) {
                throw new RuntimeException(trans('solidping::strings.errors.account_has_servers', ['account' => $user->username]));
            }

            $user->syncPermissions([]);
            $user->syncRoles([$role]);

            return $user;
        });
    }

    private function create(): User
    {
        $name = self::NAME;
        while (User::query()->where('username', $name)->orWhere('email', "$name@solidping.invalid")->exists()) {
            $name = self::NAME . '-' . Str::lower(Str::random(6));
        }

        // Nobody signs in with it: no one knows the password, and no mail reaches .invalid.
        return User::query()->create([
            'external_id' => self::EXTERNAL_ID,
            'username' => $name,
            'email' => "$name@solidping.invalid",
            'password' => Hash::make(Str::random(64)),
        ]);
    }
}
