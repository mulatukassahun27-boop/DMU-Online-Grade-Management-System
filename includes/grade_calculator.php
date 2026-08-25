<?php
/**
 * Convert numerical total score (0-100) into DMU Letter Grade & Grade Point (0.0 to 4.0)
 */
function calculateGradeDetails($total_mark) {
    $mark = floatval($total_mark);
    
    if ($mark >= 90) {
        return ['letter' => 'A+', 'number' => 4.00];
    } elseif ($mark >= 85) {
        return ['letter' => 'A',  'number' => 4.00];
    } elseif ($mark >= 80) {
        return ['letter' => 'A-', 'number' => 3.75];
    } elseif ($mark >= 75) {
        return ['letter' => 'B+', 'number' => 3.50];
    } elseif ($mark >= 70) {
        return ['letter' => 'B',  'number' => 3.00];
    } elseif ($mark >= 65) {
        return ['letter' => 'B-', 'number' => 2.75];
    } elseif ($mark >= 60) {
        return ['letter' => 'C+', 'number' => 2.50];
    } elseif ($mark >= 50) {
        return ['letter' => 'C',  'number' => 2.00];
    } elseif ($mark >= 45) {
        return ['letter' => 'C-', 'number' => 1.50];
    } elseif ($mark >= 40) {
        return ['letter' => 'D',  'number' => 1.00];
    } else {
        return ['letter' => 'F',  'number' => 0.00];
    }
}

/**
 * Determine academic standing / remark based on Cumulative ANG & Semester ANG
 */
function calculateAcademicRemark($cum_ang, $sem_ang, $current_year, $current_semester) {
    if ($cum_ang >= 2.00 && $sem_ang >= 1.75) {
        return 'Promoted';
    } elseif ($cum_ang < 2.00 && $cum_ang >= 1.50) {
        return 'Academic Warning';
    } elseif ($cum_ang < 1.50) {
        return 'Academic Dismissal';
    } else {
        return 'Promoted';
    }
}

/**
 * Format float to 2 decimal places cleanly
 */
function fmtNum($val) {
    return number_format(floatval($val), 2, '.', '');
}
?>
