<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/RoleStrategy.php';
require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../models/ModelFactory.php';
require_once __DIR__ . '/../../controllers/ControllerFactory.php';

final class DesignPatternsTest extends TestCase {
    public function testDatabaseSingletonEnforcesPrivateConstructorCloneAndWakeup(): void {
        $ref = new ReflectionClass(Database::class);

        $ctor = $ref->getConstructor();
        $this->assertNotNull($ctor);
        $this->assertTrue($ctor->isPrivate());

        $clone = $ref->getMethod('__clone');
        $this->assertTrue($clone->isPrivate());

        $this->assertTrue($ref->hasMethod('getInstance'));
        $this->assertTrue($ref->hasMethod('get'));

        $instance = $ref->newInstanceWithoutConstructor();
        $this->expectException(RuntimeException::class);
        $instance->__wakeup();
    }

    public function testRoleStrategyFactoryAndContextSelectCorrectBehaviors(): void {
        $student = RoleStrategyFactory::forRole('student');
        $this->assertInstanceOf(StudentRoleStrategy::class, $student);
        $this->assertSame('/views/home.php', $student->getHomeUrl());
        $this->assertSame('STUDENT', $student->getBadgeLabel());
        $this->assertTrue($student->canAccessPath('/views/report.php'));
        $this->assertFalse($student->canAccessPath('/views/admin-panel.php'));

        $ctx = new RoleContext($student);
        $this->assertSame('/views/home.php', $ctx->resolveHomeUrl());

        $admin = RoleStrategyFactory::forRole('admin');
        $ctx->setStrategy($admin);
        $this->assertSame('/views/admin-panel.php', $ctx->resolveHomeUrl());
        $this->assertSame('ADMIN', $ctx->getBadgeLabel());
        $this->assertTrue($ctx->canAccessPath('/views/admin-panel.php'));
        $this->assertTrue($ctx->canAccessPath('/views/maneger-lost-found.php'));

        $tech = RoleStrategyFactory::forRole('technician');
        $this->assertSame('/views/staff-dashboard.php', $tech->getHomeUrl());
        $this->assertSame('TECHNICIAN', $tech->getBadgeLabel());

        $lfMgr = RoleStrategyFactory::forRole('lost-found-manager');
        $this->assertSame('/views/maneger-lost-found.php', $lfMgr->getHomeUrl());

        $guest = RoleStrategyFactory::forRole('unknown_role');
        $this->assertInstanceOf(GuestRoleStrategy::class, $guest);
        $this->assertSame('/views/login.php', $guest->getHomeUrl());

        $this->assertSame('/views/manager-dashboard.php', getRoleHome('manager'));
        $this->assertSame('/views/staff-lost-found.php', getRoleHome('lost-found-staff'));
    }

    public function testRefreshSessionUserSyncsDbEditsAndDeactivation(): void {
        $_SESSION['user'] = [
            'id' => 14, 'name' => 'Old Name', 'email' => 'test7@miuegypt.edu.eg',
            'role' => 'student', 'studentId' => '2022-05555', 'faculty' => 'Engineering',
            'avatarUrl' => null, 'notifPrefs' => ['maintenance' => true, 'lostFound' => true, 'announcements' => false],
        ];

        $pdo = new FakePDO();
        $pdo->queueRows('FROM users WHERE id = ?', [[
            'id' => 14, 'name' => 'Updated In Neon', 'email' => 'test7@miuegypt.edu.eg',
            'role' => 'admin', 'student_id' => '2024-99999', 'faculty' => 'Computer Science',
            'avatar_url' => null, 'notif_maintenance' => false, 'notif_lost_found' => true,
            'notif_announcements' => true, 'is_active' => true, 'created_at' => '2026-12-01',
        ]]);

        refreshSessionUser($pdo, true);
        $this->assertSame('Updated In Neon', $_SESSION['user']['name']);
        $this->assertSame('admin', $_SESSION['user']['role']);
        $this->assertSame('Computer Science', $_SESSION['user']['faculty']);
        $this->assertSame('2024-99999', $_SESSION['user']['studentId']);
        $this->assertFalse($_SESSION['user']['notifPrefs']['maintenance']);

        $inactivePdo = new FakePDO();
        $inactivePdo->queueRows('FROM users WHERE id = ?', [[
            'id' => 14, 'name' => 'Updated In Neon', 'email' => 'test7@miuegypt.edu.eg',
            'role' => 'admin', 'student_id' => '2024-99999', 'faculty' => 'Computer Science',
            'avatar_url' => null, 'is_active' => false,
        ]]);

        refreshSessionUser($inactivePdo, true);
        $this->assertArrayNotHasKey('user', $_SESSION);
    }

    public function testModelFactoryCreatesExpectedBaseModelSubclasses(): void {
        $pdo = new FakePDO();

        $this->assertInstanceOf(User::class, ModelFactory::create('user', $pdo, ['name' => 'A']));
        $this->assertInstanceOf(Menu::class, ModelFactory::create('menu', $pdo));
        $this->assertInstanceOf(Report::class, ModelFactory::create('report', $pdo));
        $this->assertInstanceOf(Task::class, ModelFactory::create('task', $pdo));
        $this->assertInstanceOf(LostFound::class, ModelFactory::create('lostfound', $pdo));

        $this->expectException(InvalidArgumentException::class);
        ModelFactory::create('nonexistent', $pdo);
    }

    public function testControllerFactoryCreatesAllControllersAndRejectsUnknown(): void {
        $pdo = new FakePDO();

        $this->assertInstanceOf(AuthController::class, ControllerFactory::make('auth', $pdo));
        $this->assertInstanceOf(ProfileController::class, ControllerFactory::make('profile', $pdo));
        $this->assertInstanceOf(AdminUserController::class, ControllerFactory::make('admin-user', $pdo));
        $this->assertInstanceOf(MenuController::class, ControllerFactory::make('menu', $pdo));
        $this->assertInstanceOf(ReportController::class, ControllerFactory::make('report', $pdo));
        $this->assertInstanceOf(TaskController::class, ControllerFactory::make('task', $pdo));
        $this->assertInstanceOf(LostFoundController::class, ControllerFactory::make('lost-found', $pdo));
        $this->assertInstanceOf(MapController::class, ControllerFactory::make('map', $pdo));

        $this->expectException(InvalidArgumentException::class);
        ControllerFactory::make('does-not-exist', $pdo);
    }
}
