<?php
/**
 * Gmail SMTP credentials for outgoing mail (welcome emails, etc).
 *
 * SMTP_PASS is a Gmail APP PASSWORD, not your normal Gmail login
 * password — Gmail requires 2-Step Verification turned on first, then
 * generate this at: Google Account > Security > App Passwords.
 *
 * Keep this file out of version control / anywhere public-facing.
 */
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'ramyumconveniencestore@gmail.com');   // <-- put your sending Gmail address here
define('SMTP_PASS', 'vhji bann tsuj kmde');      // <-- put your 16-char App Password here
define('SMTP_FROM_NAME', 'Ram-yum-gmail');
