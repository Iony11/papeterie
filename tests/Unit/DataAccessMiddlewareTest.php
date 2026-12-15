<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\DataAccessMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class DataAccessMiddlewareTest extends TestCase
{
    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('redirect')
            ->with('/login');

        $middleware = new DataAccessMiddleware($app, $this->createSessionMock([]));
        $middleware->before([]);
    }

    public function testVisitorIsRedirectedAwayFromCustomerData(): void
    {
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('redirect')
            ->with('/posts');

        $session = $this->createSessionMock([
            'user_id' => 4,
            'user_role' => 'visiteur',
        ]);
        $middleware = new DataAccessMiddleware($app, $session);
        $middleware->before([]);
    }

    /**
     * @dataProvider dataRoles
     */
    public function testAdministratorManagerAndUserCanReadDatabasePages(string $role): void
    {
        $app = $this->createAppMock();
        $app->expects($this->never())->method('redirect');

        $session = $this->createSessionMock([
            'user_id' => 4,
            'user_role' => $role,
        ]);
        $middleware = new DataAccessMiddleware($app, $session);
        $middleware->before([]);
    }

    /** @return array<string,array{string}> */
    public static function dataRoles(): array
    {
        return [
            'administrator' => ['administrateur'],
            'manager' => ['gestionnaire'],
            'user' => ['utilisateur'],
        ];
    }

    /** @return Engine&\PHPUnit\Framework\MockObject\MockObject */
    private function createAppMock(): Engine
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();
    }

    /** @param array<string,mixed> $values */
    private function createSessionMock(array $values): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $session->method('get')->willReturnCallback(
            static function (string $key, $default = null) use ($values) {
                return $values[$key] ?? $default;
            }
        );
        return $session;
    }
}
