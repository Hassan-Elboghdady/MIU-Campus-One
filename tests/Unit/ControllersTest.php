<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../controllers/ControllerFactory.php';

final class ControllersTest extends TestCase {
    public function testAuthControllerLoginValidationInactiveAndSuccess(): void {
        $pdo = new FakePDO();
        $ctrl = new AuthController($pdo);

        $missing = $ctrl->login(['email' => '', 'password' => '']);
        $this->assertSame(400, $missing['status']);

        $hash = password_hash('Secret#123', PASSWORD_BCRYPT);
        $pdo->queueRows('LOWER(email) = LOWER', [[
            'id' => 1, 'name' => 'Student', 'email' => 'st@miuegypt.edu.eg',
            'password' => $hash, 'role' => 'student', 'student_id' => '2022-11111',
            'faculty' => 'Engineering', 'avatar_url' => null, 'is_active' => true,
            'notif_maintenance' => true, 'notif_lost_found' => true, 'notif_announcements' => false,
        ]]);

        $badPass = $ctrl->login(['email' => 'st@miuegypt.edu.eg', 'password' => 'WrongPass1!']);
        $this->assertSame(401, $badPass['status']);

        $ok = $ctrl->login(['email' => 'st@miuegypt.edu.eg', 'password' => 'Secret#123', 'remember' => '1']);
        $this->assertSame(200, $ok['status']);
        $this->assertTrue($ok['body']['success']);
        $this->assertSame('/views/home.php', $ok['body']['redirect']);
        $this->assertTrue($ok['meta']['remember']);
    }

    public function testAuthControllerRegisterRejectsDuplicatesAndValidates(): void {
        $pdo = new FakePDO();
        $ctrl = new AuthController($pdo);

        $invalid = $ctrl->register(['name' => '', 'email' => 'bad@gmail.com']);
        $this->assertSame(422, $invalid['status']);
        $this->assertArrayHasKey('email', $invalid['body']['errors']);

        $oldCohort = $ctrl->register([
            'name' => 'Legacy Student', 'email' => 'legacy@miuegypt.edu.eg',
            'password' => 'Campus#2026', 'confirmPassword' => 'Campus#2026',
            'studentId' => '2021-12345', 'faculty' => 'Computer Science',
        ]);
        $this->assertSame(422, $oldCohort['status']);
        $this->assertArrayHasKey('studentId', $oldCohort['body']['errors']);
        $this->assertStringContainsString('2022', $oldCohort['body']['errors']['studentId']);

        $futureCohort = $ctrl->register([
            'name' => 'Future Student', 'email' => 'future@miuegypt.edu.eg',
            'password' => 'Campus#2026', 'confirmPassword' => 'Campus#2026',
            'studentId' => '2027-00001', 'faculty' => 'Computer Science',
        ]);
        $this->assertSame(422, $futureCohort['status']);
        $this->assertArrayHasKey('studentId', $futureCohort['body']['errors']);
        $this->assertStringContainsString('2026', $futureCohort['body']['errors']['studentId']);

        $pdo->queueRows('INSERT INTO users', [['id' => 77]]);
        $slashId = $ctrl->register([
            'name' => 'Slash Student', 'email' => 'slash@miuegypt.edu.eg',
            'password' => 'Campus#2026', 'confirmPassword' => 'Campus#2026',
            'studentId' => '2025/05555', 'faculty' => 'Computer Science',
        ]);
        $this->assertSame(200, $slashId['status']);
        $this->assertSame('2025-05555', $slashId['body']['user']['studentId']);
        $registration = array_values(array_filter(
            $pdo->executions,
            static fn(array $execution): bool => str_contains($execution['query'], 'INSERT INTO users')
        ))[0];
        $this->assertSame('2025-05555', $registration['params'][3]);

        $pdo->queueRows('REGEXP_REPLACE(TRIM(name)', [['id' => 77]]);
        $pdo->queueRows('SELECT id FROM users WHERE LOWER(email)', [['id' => 99]]);
        $pdo->queueRows('TRIM(student_id)', [['id' => 88]]);
        $dup = $ctrl->register([
            'name' => 'Ahmed Nasser', 'email' => 'dup@miuegypt.edu.eg',
            'password' => 'Campus#2026', 'confirmPassword' => 'Campus#2026',
            'studentId' => '2022-99999', 'faculty' => 'Computer Science',
        ]);
        $this->assertSame(409, $dup['status']);
        $this->assertArrayHasKey('name', $dup['body']['errors']);
        $this->assertArrayHasKey('email', $dup['body']['errors']);
        $this->assertArrayHasKey('studentId', $dup['body']['errors']);
    }

    public function testAdminUserControllerEnforcesSelfProtectionAndDeletes(): void {
        $pdo = new FakePDO();
        $ctrl = new AdminUserController($pdo);

        $selfDelete = $ctrl->deleteUser(5, 5);
        $this->assertSame(400, $selfDelete['status']);
        $this->assertStringContainsString('cannot delete your own account', $selfDelete['body']['error']);

        $pdo->queueRows('FROM users WHERE id = ?', [[
            'id' => 5, 'name' => 'Admin', 'email' => 'admin@miuegypt.edu.eg',
            'role' => 'admin', 'student_id' => null, 'faculty' => null, 'is_active' => true,
        ]]);
        $selfDeactivate = $ctrl->updateUser(5, [
            'name' => 'Admin', 'email' => 'admin@miuegypt.edu.eg', 'role' => 'admin', 'isActive' => false,
        ], 5);
        $this->assertSame(422, $selfDeactivate['status']);

        $pdo->queueRows('SELECT id FROM users WHERE id = ?', [['id' => 9]]);
        $delOk = $ctrl->deleteUser(9, 5);
        $this->assertSame(200, $delOk['status']);
        $this->assertTrue($delOk['body']['success']);
    }

    public function testProfileControllerChangePasswordFlow(): void {
        $pdo = new FakePDO();
        $ctrl = new ProfileController($pdo);

        $pdo->queueRows('FROM users WHERE id = ?', [[
            'id' => 4, 'password' => password_hash('OldPass#123', PASSWORD_BCRYPT),
        ]]);

        $wrong = $ctrl->changePassword(4, [
            'currentPassword' => 'WrongPass#1',
            'newPassword'     => 'NewPass#123',
            'confirmPassword' => 'NewPass#123',
        ]);
        $this->assertSame(401, $wrong['status']);

        $samePw = $ctrl->changePassword(4, [
            'currentPassword' => 'OldPass#123',
            'newPassword'     => 'OldPass#123',
            'confirmPassword' => 'OldPass#123',
        ]);
        $this->assertSame(422, $samePw['status']);
        $this->assertArrayHasKey('newPassword', $samePw['body']['errors']);

        $ok = $ctrl->changePassword(4, [
            'currentPassword' => 'OldPass#123',
            'newPassword'     => 'NewPass#123',
            'confirmPassword' => 'NewPass#123',
        ]);
        $this->assertSame(200, $ok['status']);
        $this->assertTrue($ok['body']['success']);
    }

    public function testResetPasswordRejectsReusingCurrentPassword(): void {
        $pdo = new FakePDO();
        $pdo->queueRows('LOWER(email) = LOWER', [[
            'id' => 4, 'name' => 'Student', 'email' => 'st@miuegypt.edu.eg',
            'password' => password_hash('SamePass#123', PASSWORD_BCRYPT),
            'is_active' => true,
        ]]);
        $pdo->queueRows('FROM password_resets', [['id' => 11]]);

        $auth = new AuthController($pdo);
        $res = $auth->resetPassword([
            'otp'             => '123456',
            'newPassword'     => 'SamePass#123',
            'confirmPassword' => 'SamePass#123',
        ], 'st@miuegypt.edu.eg');

        $this->assertSame(422, $res['status']);
        $this->assertArrayHasKey('newPassword', $res['body']['errors']);
    }

    public function testReportTaskAndMapControllersEnforceRules(): void {
        $pdo = new FakePDO();

        $taskCtrl = new TaskController($pdo);
        $denied = $taskCtrl->createTask(['id' => 2, 'role' => 'student'], []);
        $this->assertSame(403, $denied['status']);

        $badNotif = $taskCtrl->markNotificationsRead(2, []);
        $this->assertSame(422, $badNotif['status']);

        $changeDenied = $taskCtrl->respondChangeRequest(['id' => 3, 'role' => 'staff'], ['id' => 1, 'status' => 'approved']);
        $this->assertSame(403, $changeDenied['status']);

        $teamNoId = $taskCtrl->updateTeamMember(0, ['id' => 1, 'role' => 'manager'], []);
        $this->assertSame(400, $teamNoId['status']);

        $reportCtrl = new ReportController($pdo);
        $emptyComment = $reportCtrl->addComment('1', '   ', ['id' => 2, 'role' => 'student']);
        $this->assertSame(422, $emptyComment['status']);

        $badStatus = $reportCtrl->listReports(['status' => 'invalid_status'], ['id' => 2, 'role' => 'student']);
        $this->assertSame(422, $badStatus['status']);

        $lfCtrl = new LostFoundController($pdo);
        $badMod = $lfCtrl->moderateItem('1', 'unknown', 1);
        $this->assertSame(422, $badMod['status']);

        $claimCollectMissing = $lfCtrl->handleClaimDecision('5', 'collect', [], ['id' => 4, 'role' => 'lost-found-staff']);
        $this->assertSame(422, $claimCollectMissing['status']);

        $pdo->queueRows('FROM campus_map_locations', [
            ['id' => 'main-bldg', 'name' => 'Main Building', 'category' => 'building', 'placed' => true, 'x' => 0.45, 'y' => 0.55, 'image_data' => ''],
        ]);
        $mapCtrl = new MapController($pdo);
        $locs = $mapCtrl->listMapRecords('location');
        $this->assertSame(200, $locs['status']);
        $this->assertCount(1, $locs['body']['locations']);
        $this->assertSame(0.45, $locs['body']['locations'][0]['x']);

        $badContact = $mapCtrl->saveEmergencyContact('POST', ['name' => 'Security', 'role' => 'Desk', 'phone' => 'bad']);
        $this->assertSame(422, $badContact['status']);
    }
}
