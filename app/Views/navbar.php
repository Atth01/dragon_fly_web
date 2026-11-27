<?php

declare(strict_types=1);

?>

<nav class="public-navbar">
    <div class="public-navbar-container">

        <!-- LOGO -->
        <a href="<?= APP_URL ?>/index.php" class="public-brand">
            <div class="public-brand-logo">
                DF
            </div>

            <div class="public-brand-text">
                <strong>DRAGONFLY</strong>
                <span>SWIMMING CLUB</span>
            </div>
        </a>

        <!-- NAVIGATION -->
        <div class="public-nav-links">

            <a href="<?= APP_URL ?>/index.php" class="active">
                Home
            </a>

            <a href="<?= APP_URL ?>/about.php">
                About
            </a>

            <a href="<?= APP_URL ?>/programs.php">
                Programs
            </a>

            <a href="<?= APP_URL ?>/schedule.php">
                Schedule
            </a>

            <a href="<?= APP_URL ?>/gallery_public.php">
                Gallery
            </a>

            <a href="<?= APP_URL ?>/contact.php">
                Contact
            </a>

        </div>

        <!-- CTA BUTTONS -->
        <div class="public-nav-actions">

            <a href="<?= APP_URL ?>/login.php" class="public-nav-login">
                Login
            </a>

            <a href="<?= APP_URL ?>/registration.php" class="public-nav-cta">
                Join Us
            </a>

        </div>

    </div>
</nav>