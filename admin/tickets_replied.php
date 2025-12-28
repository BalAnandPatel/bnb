<?php
require_once __DIR__ . '/admin_header.php';

$where = "WHERE status='replied'";
$title = "Replied Tickets";

require __DIR__ . '/ticket_list_view.php';
