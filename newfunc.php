<?php
require_once __DIR__ . '/include/bootstrap.php';

if (!function_exists('display_specs')) {
    function display_specs() {
        global $con;
        $res = $con->query('SELECT DISTINCT spec FROM doctb WHERE spec IS NOT NULL AND spec <> "" ORDER BY spec ASC');
        if (!$res) return;
        while ($row = $res->fetch_assoc()) {
            echo '<option value="' . e($row['spec']) . '" data-value="' . e($row['spec']) . '">' . e($row['spec']) . '</option>';
        }
    }
}

if (!function_exists('display_docs')) {
    function display_docs() {
        global $con;
        $res = $con->query('SELECT username, spec, docFees FROM doctb ORDER BY username ASC');
        if (!$res) return;
        while ($row = $res->fetch_assoc()) {
            echo '<option value="' . e($row['username']) . '" data-value="' . e((string)$row['docFees']) . '" data-spec="' . e($row['spec']) . '">Dr. ' . e($row['username']) . '</option>';
        }
    }
}
