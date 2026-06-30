<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

log_activity('logout');
logout_user();
session_start(); // fresh session for the flash message
flash('success', 'You have been signed out.');
redirect('login.php');
