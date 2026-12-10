<?php

namespace Tests\Feature;

use App\Models\User;
use App\Http\Middleware\CheckEmailVerification;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LocalKycSimulationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->detectEnvironment(fn () => 'local');
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge();
        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new \RuntimeException('Local KYC feature tests must use an isolated SQLite database.');
        }

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->unsignedTinyInteger('status')->default(1);
            $table->unsignedTinyInteger('kyc')->default(0);
            $table->timestamps();
        });

        $this->withoutMiddleware();
    }

    public function test_local_user_can_simulate_level_one_and_two_without_downgrading(): void
    {
        $user = User::create([
            'first_name' => 'Local',
            'last_name' => 'Tester',
            'email' => 'local-kyc@example.test',
            'password' => bcrypt('password'),
            'status' => 1,
            'kyc' => 0,
        ]);

        $this->actingAs($user)
            ->post(route('user.kyc.local-simulate'), ['level' => 1])
            ->assertRedirect(route('user.kyc'));

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(1, (int) $user->kyc);

        $this->post(route('user.kyc.local-simulate'), ['level' => 2])
            ->assertRedirect(route('user.kyc'));

        $user->refresh();
        $this->assertSame(4, (int) $user->kyc);

        $this->post(route('user.kyc.local-simulate'), ['level' => 1])
            ->assertRedirect(route('user.kyc'));

        $this->assertSame(4, (int) $user->fresh()->kyc);
    }

    public function test_local_kyc_simulator_is_not_available_outside_local_environment(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $user = User::create([
            'first_name' => 'Local',
            'last_name' => 'Tester',
            'email' => 'production-kyc@example.test',
            'password' => bcrypt('password'),
            'status' => 1,
            'kyc' => 0,
        ]);

        $this->actingAs($user)
            ->post(route('user.kyc.local-simulate'), ['level' => 2])
            ->assertNotFound();

        $this->assertSame(0, (int) $user->fresh()->kyc);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_unverified_users_can_reach_kyc_only_in_the_local_environment(): void
    {
        $request = Request::create('/user/kyc', 'GET');
        $route = new RoutingRoute('GET', 'user/kyc', ['as' => 'user.kyc', 'uses' => static fn () => null]);
        $request->setRouteResolver(static fn () => $route);

        $response = (new CheckEmailVerification())->handle($request, static fn () => response('allowed'));

        $this->assertSame('allowed', $response->getContent());
    }
}
