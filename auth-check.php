<?php
/**
 * Include at the top of protected pages.
 *   $requireAdmin = true;  (optional, set BEFORE including) => admin only
 */
require_once __DIR__ . '/functions.php';
if (!empty($requireAdmin)) { require_admin(); } else { require_login(); }
