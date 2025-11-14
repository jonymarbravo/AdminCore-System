<?php
// email_config.php - SIMPLE VERSION FOR XAMPP
// This file should be loaded AFTER config.php

// Email Configuration for Gmail (XAMPP/Local Development)
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'admcore135@gmail.com');
define('MAIL_PASSWORD', 'qmjl lxfu bgpu skue');
define('MAIL_FROM_EMAIL', 'admcore135@gmail.com');
define('MAIL_FROM_NAME', 'AdminCore System');
define('MAIL_ENCRYPTION', 'tls');

// NOTE: When deploying to InfinityFree, you'll need to:
// 1. Use a different email service (SendGrid, Mailgun, etc.)
// 2. Update these constants with production values
// 3. InfinityFree blocks Gmail SMTP on port 587