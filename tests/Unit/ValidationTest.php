<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../utils/validation.php';

final class ValidationTest extends TestCase {
    public function testValidRolesAndFacultiesContainExpectedValues(): void {
        $roles = getValidRoles();
        $this->assertContains('student', $roles);
        $this->assertContains('admin', $roles);
        $this->assertContains('lost-found-manager', $roles);

        $faculties = getValidFaculties();
        $this->assertContains('Computer Science', $faculties);
        $this->assertContains('Engineering', $faculties);
    }

    public function testValidateMiuEmailAcceptsValidDomains(): void {
        $this->assertNull(validateMiuEmail('ahmed2212345@miuegypt.edu.eg'));
        $this->assertNull(validateMiuEmail('admin@miu.edu.eg'));
        $this->assertNull(validateMiuEmail('Staff.Member+1@MIUEGYPT.EDU.EG'));
    }

    public function testValidateMiuEmailRejectsEmptyAndExternalDomains(): void {
        $this->assertSame('Email is required.', validateMiuEmail(''));
        $this->assertNotNull(validateMiuEmail('student@gmail.com'));
        $this->assertNotNull(validateMiuEmail('invalid-email'));
    }

    public function testValidatePasswordStrengthEnforcesAllRules(): void {
        $this->assertNull(validatePasswordStrength('CampusOne#2026'));
        $this->assertSame('Password is required.', validatePasswordStrength(''));
        $this->assertStringContainsString('at least 8 characters', (string) validatePasswordStrength('Ab1!'));
        $this->assertStringContainsString('one uppercase letter', (string) validatePasswordStrength('campus1!'));
        $this->assertStringContainsString('one lowercase letter', (string) validatePasswordStrength('CAMPUS1!'));
        $this->assertStringContainsString('one number', (string) validatePasswordStrength('CampusOne!'));
        $this->assertStringContainsString('one special character', (string) validatePasswordStrength('CampusOne2026'));
    }

    public function testValidateStudentIdFormat(): void {
        $this->assertNull(validateStudentId('2022-12345'));
        $this->assertNull(validateStudentId('2025/05555'));
        $this->assertNull(validateStudentId('2023-0456'));
        $this->assertNull(validateStudentId('2026-00001'));
        $this->assertSame('Student ID is required.', validateStudentId(''));
        $this->assertNotNull(validateStudentId('22-12345'));
        $this->assertNotNull(validateStudentId('2022-123456'));
        $this->assertNotNull(validateStudentId('ABCD-1234'));

        $below2022 = validateStudentId('2021-12345');
        $this->assertNotNull($below2022);
        $this->assertStringContainsString('2022', (string) $below2022);
        $this->assertNotNull(validateStudentId('2019-00001'));

        $above2026 = validateStudentId('2027-00001');
        $this->assertNotNull($above2026);
        $this->assertStringContainsString('2026', (string) $above2026);

        $this->assertNull(validateStudentId('2021-12345', null, null));
    }
}
