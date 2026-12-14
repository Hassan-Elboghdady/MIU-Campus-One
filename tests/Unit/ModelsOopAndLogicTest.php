<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Report.php';
require_once __DIR__ . '/../../models/Task.php';
require_once __DIR__ . '/../../models/LostFound.php';

final class ModelsOopAndLogicTest extends TestCase {
    public function testUserModelEncapsulationHydrationAndSessionArray(): void {
        $pdo = new FakePDO();
        $user = new User($pdo, [
            'id'         => 7,
            'name'       => 'Sara Ahmed',
            'email'      => 'sara@miuegypt.edu.eg',
            'role'       => 'student',
            'student_id' => '2022-00112',
            'faculty'    => 'Computer Science',
            'is_active'  => true,
        ]);

        $this->assertInstanceOf(BaseModel::class, $user);
        $this->assertInstanceOf(JsonSerializable::class, $user);
        $this->assertSame(7, $user->getId());
        $this->assertSame('Sara Ahmed', $user->getName());
        $user->setRole('ADMIN');
        $this->assertSame('admin', $user->getRole());

        $session = User::toSessionArray([
            'id' => 7, 'name' => 'Sara Ahmed', 'email' => 'sara@miuegypt.edu.eg',
            'role' => 'student', 'student_id' => '2022-00112', 'faculty' => 'Computer Science',
            'avatar_url' => null, 'notif_maintenance' => true, 'notif_lost_found' => false,
            'notif_announcements' => true,
        ]);
        $this->assertSame('2022-00112', $session['studentId']);
        $this->assertFalse($session['notifPrefs']['lostFound']);
    }

    public function testReportOopPropertiesAndSmartAutoDetection(): void {
        $report = new Report(null, [
            'id'          => 15,
            'ticket_id'   => 'RPT-2026-0015',
            'student_id'  => 3,
            'category'    => 'electrical',
            'priority'    => 'high',
            'title'       => 'Exposed sparking wire near lab socket',
            'description' => 'Dangerous smoke smell',
            'location'    => 'Main 201',
        ]);

        $this->assertSame('RPT-2026-0015', $report->getTicketId());
        $this->assertSame('electrical', $report->getCategory());
        $this->assertSame('Electrical', $report->getCategoryLabel());
        $this->assertSame('high', $report->getPriority());
        $report->setPriority('emergency');
        $this->assertSame('emergency', $report->getPriority());

        $this->assertSame('electrical', Report::detectCategory('Exposed electrical wire spark', 'outlet broken'));
        $this->assertSame('plumbing', Report::detectCategory('Water pipe leak in restroom', 'flooding floor'));
        $this->assertSame('emergency', Report::detectPriority('Fire smoke hazard sparking', 'emergency danger'));
        $this->assertSame('network', Report::resolveCategory('network', 'title', 'desc'));
        $this->assertNull(Report::resolveCategory('invalid_category', 'title', 'desc'));
    }

    public function testTaskOopHierarchyFormattingAndMapping(): void {
        $task = new Task(null, [
            'id'          => 42,
            'report_id'   => 9,
            'assigned_to' => 5,
            'status'      => 'in_progress',
            'priority'    => 'high',
        ]);

        $this->assertInstanceOf(BaseModel::class, $task);
        $this->assertSame('MNT-042', $task->getFormattedId());
        $this->assertSame('in_progress', $task->toMappedReportStatus());

        $pdoTask = (new FakePDO())->queueRows('FROM tasks', [['id' => 42]]);
        $this->assertSame(42, Task::resolveTaskId($pdoTask, 'MNT-042'));
        $pdoTask7 = (new FakePDO())->queueRows('FROM tasks', [['id' => 7]]);
        $this->assertSame(7, Task::resolveTaskId($pdoTask7, '7'));
        $this->assertSame('resolved', Task::mapToReportStatus('resolved', null));
        $this->assertSame('closed', Task::mapToReportStatus('cancelled', null));
        $this->assertSame('assigned', Task::mapToReportStatus('pending', 5));
        $this->assertSame('submitted', Task::mapToReportStatus('pending', null));
    }

    public function testLostFoundOopHelpersAndPayloadValidation(): void {
        $lf = new LostFound(null, [
            'id'        => 3,
            'item_code' => 'LF-0003',
            'type'      => 'found',
            'category'  => 'electronics',
            'title'     => 'Black Dell Charger',
            'status'    => 'approved',
            'location'  => 'Library',
        ]);

        $this->assertInstanceOf(BaseModel::class, $lf);
        $this->assertSame('Electronics', $lf->getCategoryLabel());
        $this->assertSame(6, strlen(LostFound::generatePickupCode(6)));
        $this->assertTrue(LostFound::isStaffOrManager('lost-found-staff'));
        $this->assertTrue(LostFound::isStaffOrManager('admin'));
        $this->assertFalse(LostFound::isStaffOrManager('student'));

        $invalid = LostFound::validateItemPayload(['type' => 'bad', 'title' => '', 'location' => '']);
        $this->assertNotEmpty($invalid['errors']);

        $valid = LostFound::validateItemPayload([
            'type' => 'lost', 'category' => 'keys', 'title' => 'Silver Keychain',
            'location' => 'Building R', 'event_date' => '2026-12-10',
        ]);
        $this->assertArrayNotHasKey('errors', $valid);
        $this->assertSame('keys', $valid['data']['category']);
    }
}
