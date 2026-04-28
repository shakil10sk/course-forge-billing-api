<?php

// Mute PHP 8.5 deprecation noise from Laravel's stock config files
// before PHPUnit boots the autoloader.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

require __DIR__.'/../vendor/autoload.php';
