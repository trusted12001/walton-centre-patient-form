<?php
// lib/validate.php
declare(strict_types=1);

/*
 * ---- Existing helpers (kept for backward compatibility) ----
 */

function str_req($arr, $key) {
  if (!isset($arr[$key])) return null;
  $v = trim((string)$arr[$key]);
  return ($v === '') ? null : $v;
}

function int_req($arr, $key) {
  if (!isset($arr[$key])) return null;
  if ($arr[$key] === '' || $arr[$key] === null) return null;
  if (!is_numeric($arr[$key])) return null;
  return (int)$arr[$key];
}

function date_req($arr, $key) {
  if (!isset($arr[$key])) return null;
  $v = trim((string)$arr[$key]);
  if ($v === '') return null;

  // Accepts YYYY-MM-DD only (legacy behavior)
  $d = date_create_from_format('Y-m-d', $v);

  // SAFETY: getLastErrors() may return false; normalize to array
  $errors = DateTime::getLastErrors();
  if ($errors === false) {
    $errors = ['warning_count' => 0, 'error_count' => 0];
  }

  if ($d && !$errors['warning_count'] && !$errors['error_count']) {
    return $v; // keep legacy return type (string)
  }
  return null;
}


/** Normalize a string: trim; return null if empty. */
function normalize_str(?string $s): ?string {
  if ($s === null) return null;
  $s = trim($s);
  return $s === '' ? null : $s;
}

/** Optional int: returns int or null if missing/blank/non-numeric. */
function int_optional($val): ?int {
  if ($val === null || $val === '') return null;
  if (!is_numeric($val)) return null;
  return (int)$val;
}

/** Require an integer id; throws InvalidArgumentException if invalid. */
function require_int_id($val): int {
  if ($val === null || $val === '' || !is_numeric($val)) {
    throw new InvalidArgumentException('Missing or invalid "id"');
  }
  return (int)$val;
}

/*
 * Try many common date formats (UK-first), return DateTime|null.
 */
function parse_flexible_date(?string $s): ?DateTime {
  if ($s === null) return null;
  $s = trim($s);
  if ($s === '') return null;

  $formats = [
    // UK-first
    'd/m/Y','d-m-Y','d.m.Y',
    // ISO
    'Y-m-d','Y/m/d','Y.m.d',
    // US
    'm/d/Y','m-d-Y','m.d.Y',
  ];

  foreach ($formats as $fmt) {
    $dt = DateTime::createFromFormat($fmt, $s);
    if ($dt instanceof DateTime) {
      $err = DateTime::getLastErrors();
      if ($err === false) {
        $err = ['warning_count' => 0, 'error_count' => 0];
      }
      if (!$err['warning_count'] && !$err['error_count']) {
        $dt->setTime(0, 0, 0);
        return $dt;
      }
    }
  }

  // Fallback: strtotime safety net (handles many human formats)
  $ts = strtotime($s);
  if ($ts !== false) {
    $dt = (new DateTime())->setTimestamp($ts)->setTime(0, 0, 0);
    return $dt;
  }

  // Non-empty but not parseable
  throw new InvalidArgumentException('Invalid date format: ' . $s);
}

/** Convert a DateTime to ISO 'Y-m-d' (or return null if null). */
function datetime_to_iso(?DateTime $dt): ?string {
  return $dt ? $dt->format('Y-m-d') : null;
}

/*
 * Convert a loose input (string|null) into ISO 'Y-m-d' or null.
 */
function to_iso_date_or_null(?string $s): ?string {
  $dt = parse_flexible_date($s);
  return datetime_to_iso($dt);
}
