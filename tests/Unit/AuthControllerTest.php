<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testRootRedirectsToLogin(): void
    {
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('redirect')
            ->with('/login');

        $controller = new AuthController($app, new SimplePdo('sqlite::memory:'), $this->createSessionMock([]));
        $controller->root();
    }

    /**
     * @dataProvider roleRedirects
     */
    public function testAuthenticatedUserIsRedirectedToRoleHome(string $role, string $expectedPath): void
    {
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('redirect')
            ->with($expectedPath);

        $session = $this->createSessionMock([
            'user_id' => 1,
            'user_role' => $role,
        ]);
        $controller = new AuthController($app, new SimplePdo('sqlite::memory:'), $session);
        $controller->login();
    }

    /** @return array<string,array{string,string}> */
    public static function roleRedirects(): array
    {
        return [
            'administrator' => ['administrateur', '/categories'],
            'manager' => ['gestionnaire', '/customers'],
            'user' => ['utilisateur', '/customers'],
            'visitor' => ['visiteur', '/posts'],
        ];
    }

    /** @return Engine&\PHPUnit\Framework\MockObject\MockObject */
    private function createAppMock(): Engine
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'render'])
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
