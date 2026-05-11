<?php
require_once __DIR__ . '/includes/functions.php';
session_destroy();
session_start();
flash('success', 'You have been signed out successfully.');
redirect('index.php');
