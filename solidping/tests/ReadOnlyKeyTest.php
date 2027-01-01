<?php

namespace SolidPing\Pelican\Tests;

use App\Models\ApiKey;
use App\Models\Role;
use App\Models\Server;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\Client\Factory;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route as Router;
use Livewire\Livewire;
use RuntimeException;
use SolidPing\Pelican\Filament\Admin\Pages\SolidPing;
use SolidPing\Pelican\Services\Connection;
use SolidPing\Pelican\Services\ReadOnlyAccount;

/** What the key sent to SolidPing can do, asked to the routes of the panel. */
class ReadOnlyKeyTest extends SolidPingTestCase
{
    private Server $server;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->server = $this->createServerModel();
        $this->configure();
        $this->emptySolidping();
        (new Connection())->connect($this->admin);
        $this->key = $this->calls('PUT')[0]['body']['config']['apiKey'];
    }

    protected function tearDown(): void
    {
        Filament::setCurrentPanel(null);

        parent::tearDown();
    }

    /** What the daemon answers. */
    private function daemon(array $body): void
    {
        Http::swap(new Factory());
        Http::fake(['*' => Http::response($body)]);
    }

    private function asKey(string $method, string $uri): int
    {
        // Each request signs in on its own, as calls of SolidPing do.
        $this->app['auth']->forgetGuards();

        // The right the power route asks for depends on the signal.
        $body = str_ends_with($uri, '/power') ? ['signal' => 'kill'] : [];

        return $this->withToken($this->key)->json($method, $uri, $body)->status();
    }

    public function test_it_reads_what_solidping_needs(): void
    {
        $this->daemon(['state' => 'running', 'is_suspended' => false, 'utilization' => [
            'memory_bytes' => 1, 'cpu_absolute' => 1, 'disk_bytes' => 1, 'uptime' => 1,
            'network' => ['rx_bytes' => 1, 'tx_bytes' => 1],
        ]]);

        $this->withToken($this->key)->getJson('/api/client/account')->assertOk();
        $this->withToken($this->key)->getJson('/api/client?type=admin-all&include=allocations,egg')->assertOk()
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.attributes.uuid', $this->server->uuid)
            ->assertJsonPath('data.0.attributes.relationships.allocations.data.0.attributes.port', $this->server->allocation->port)
            ->assertJsonPath('data.0.attributes.relationships.egg.attributes.name', $this->server->egg->name)
            ->assertJsonPath('data.0.attributes.relationships.variables.attributes', null);
        $this->withToken($this->key)->getJson("/api/client/servers/{$this->server->uuid}")->assertOk();
        $this->withToken($this->key)->getJson("/api/client/servers/{$this->server->uuid}/resources")->assertOk()
            ->assertJsonPath('attributes.current_state', 'running');
    }

    public function test_it_can_call_nothing_else_on_a_server(): void
    {
        $this->daemon([]);
        $allowed = [];
        $refused = 0;

        foreach ($this->routes('api/client/servers/') as [$method, $uri]) {
            $status = $this->asKey($method, str_replace('{server}', $this->server->uuid, $uri));
            in_array($status, [403, 404], true) ? $refused++ : $allowed[] = "$method $uri $status";
        }

        // The websocket token only lets it follow the console and the installation output.
        $this->assertSame([
            'GET api/client/servers/{server} 200',
            'GET api/client/servers/{server}/websocket 200',
            'GET api/client/servers/{server}/resources 200',
        ], $allowed);
        $this->assertGreaterThan(50, $refused);
    }

    public function test_it_cannot_use_the_application_api(): void
    {
        $tried = 0;
        foreach ($this->routes('api/application/') as [$method, $uri]) {
            $status = $this->asKey($method, preg_replace('/\{\w+\??\}/', '1', $uri));
            $this->assertContains($status, [403, 404], "$method $uri");
            $tried++;
        }

        $this->assertGreaterThan(50, $tried);
        // Not only for lack of something to find.
        $this->assertSame(403, $this->asKey('GET', "/api/application/servers/{$this->server->id}"));
        $this->assertSame(403, $this->asKey('DELETE', "/api/application/servers/{$this->server->id}"));
    }

    public function test_the_account_has_the_two_permissions_and_no_others(): void
    {
        $account = (new ReadOnlyAccount())->find();

        $this->assertEqualsCanonicalizing(['viewList server', 'view server'], $account->getAllPermissions()->pluck('name')->all());
        $this->assertFalse($account->isRootAdmin());
    }

    public function test_connecting_again_takes_back_rights_given_since(): void
    {
        $account = (new ReadOnlyAccount())->find();
        $account->syncRoles(Role::getRootAdmin());

        (new Connection())->connect($this->admin);

        $account = (new ReadOnlyAccount())->find();
        $this->assertFalse($account->isRootAdmin());
        $this->assertSame([ReadOnlyAccount::ROLE], $account->roles->pluck('name')->all());
        $this->assertSame(1, User::query()->where('external_id', ReadOnlyAccount::EXTERNAL_ID)->count());
    }

    public function test_an_account_that_owns_a_server_is_refused(): void
    {
        $this->server->update(['owner_id' => (new ReadOnlyAccount())->find()->id]);

        $this->expectException(RuntimeException::class);
        (new Connection())->connect($this->admin);
    }

    public function test_a_name_already_taken_is_left_alone(): void
    {
        (new ReadOnlyAccount())->find()->delete();
        $somebody = User::factory()->create(['username' => 'solidping']);

        $account = (new ReadOnlyAccount())->ensure();

        $this->assertFalse($account->is($somebody));
        $this->assertStringStartsWith('solidping-', $account->username);
        $this->assertEmpty($somebody->fresh()->roles);
    }

    public function test_the_key_of_an_administrator_from_an_older_version_is_replaced_and_deleted(): void
    {
        $old = $this->admin->createToken('SolidPing', null)->accessToken;
        config()->set('solidping.api_key_id', $old->identifier);
        config()->set('solidping.check_uid', 'chk-1');
        $this->assertTrue((new Connection())->keyCanWrite());

        Http::swap(new Factory());
        $this->emptySolidping([
            'GET checks/chk-1' => [200, ['uid' => 'chk-1', 'config' => []]],
            'PATCH checks/chk-1' => [200, ['uid' => 'chk-1']],
        ]);
        $warning = trans('solidping::strings.page.writable_key');
        Livewire::actingAs($this->admin)->test(SolidPing::class)
            ->assertSee($warning)
            ->callAction('connect')
            ->assertDontSee($warning);

        $this->assertNull(ApiKey::query()->find($old->id));
        $sent = ApiKey::findToken($this->calls('PATCH')[0]['body']['config']['apiKey']);
        $this->assertTrue($sent->user->is((new ReadOnlyAccount())->find()));
        $this->assertFalse((new Connection())->keyCanWrite());
    }

    /** @return array<int, array{string, string}> */
    private function routes(string $prefix): array
    {
        return collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), $prefix))
            ->flatMap(fn (Route $route) => array_map(
                fn (string $method) => [$method, $route->uri()],
                array_diff($route->methods(), ['HEAD']),
            ))
            ->values()->all();
    }
}
