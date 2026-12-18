<?php
/**
 * Shared Validation Helpers (Sprint 1 — Auth & User Management)
 */

function getValidRoles(): array {
    return ['student', 'staff', 'technician', 'manager', 'lost-found-staff', 'lost-found-manager', 'admin'];
}

function getValidFaculties(): array {
    return [
        'Engineering', 'Computer Science', 'Business', 'Mass Communication',
        'Oral & Dental Medicine', 'Pharmacy', 'Arts & Design', 'Languages',
        'Dentistry', 'Language & Translation'
    ];
}

function validateMiuEmail(string $email): ?string {
    if ($email === '') {
        return 'Email is required.';
    }
    if (!preg_match('/^[a-zA-Z0-9._%+\-]+@(miuegypt\.edu\.eg|miu\.edu\.eg)$/i', $email)) {
        return 'Must be a valid @miuegypt.edu.eg or @miu.edu.eg address.';
    }
    return null;
}

function validatePasswordStrength(string $password, string $requiredMessage = 'Password is required.'): ?string {
    if ($password === '') {
        return $requiredMessage;
    }
    $pwErrors = [];
    if (strlen($password) < 8)                     $pwErrors[] = 'at least 8 characters';
    if (!preg_match('/[A-Z]/', $password))          $pwErrors[] = 'one uppercase letter';
    if (!preg_match('/[a-z]/', $password))          $pwErrors[] = 'one lowercase letter';
    if (!preg_match('/[0-9]/', $password))          $pwErrors[] = 'one number';
    if (!preg_match('/[^A-Za-z0-9]/', $password))   $pwErrors[] = 'one special character';

    if (!empty($pwErrors)) {
        return 'Password needs: ' . implode(', ', $pwErrors) . '.';
    }
    return null;
}

function validateStudentId(string $studentId, ?int $minYear = 2022, ?int $maxYear = 2026): ?string {
    if ($studentId === '') {
        return 'Student ID is required.';
    }
    if (!preg_match('/^\d{4}[-\/]\d{4,5}$/', $studentId)) {
        return 'Invalid format. Use YYYY-NNNNN or YYYY/NNNNN (e.g. 2025/05555).';
    }
    $year = (int) substr($studentId, 0, 4);
    if ($minYear !== null && $year < $minYear) {
        return "Students with an ID below {$minYear} cannot sign up.";
    }
    if ($maxYear !== null && $year > $maxYear) {
        return "Student ID year must be between " . ($minYear ?? 'any year') . " and {$maxYear}.";
    }
    return null;
}

function normalizeStudentId(string $studentId): string {
    return str_replace('/', '-', trim($studentId));
}
