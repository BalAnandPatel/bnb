<?php
require_once __DIR__ . '/admin_header.php';

$where = "WHERE status='closed'";
$title = "Closed Tickets";

require __DIR__ . '/ticket_list_view.php';
