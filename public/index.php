<?php

declare(strict_types=1);

// Load application configuration
require_once __DIR__ . '/../config/app.php';

// Load database connection
require_once APP_ROOT . '/config/database.php';

// Homepage information
$pageTitle = APP_NAME . ' | Swimming Club';
$pageDescription = 'DragonFly Swimming Club - Building confidence, discipline, skills, and character through swimming.';

// Load public layout header
require APP_ROOT . '/app/Views/public/public_header.php';

// Load homepage content
require APP_ROOT . '/app/Views/home.php';

// Load public layout footer
require APP_ROOT . '/app/Views/footer.php';